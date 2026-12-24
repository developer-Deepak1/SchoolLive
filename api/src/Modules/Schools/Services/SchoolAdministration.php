<?php
namespace SchoolLive\Modules\Schools\Services;

use PDO;
use SchoolLive\Modules\Authentication\SessionSecurity;
use SchoolLive\Modules\Authentication\PasswordReset;

final class SchoolAdministration {
    public function __construct(private PDO $db) {}
    private function authorize(array $actor): void {
        if (($actor['role']??null)!=='super_admin') throw new SchoolLookupException('Forbidden',403);
    }
    private function field(array $data,string $key,int $max,bool $required=false): ?string {
        $raw=$data[$key]??null;
        if ($raw!==null && !is_string($raw)) throw new SchoolLookupException("Invalid $key",400);
        $v=trim($raw??'');
        if (($required && $v==='') || strlen($v)>$max) throw new SchoolLookupException("Invalid $key",400);
        return $v===''?null:$v;
    }
    private function schoolFields(array $data): array {
        $name=$this->field($data,'SchoolName',100,true); $code=strtoupper($this->field($data,'SchoolCode',20,true));
        if (!preg_match('/^[A-Z0-9_-]+$/D',$code)) throw new SchoolLookupException('Invalid school code',400);
        $email=$this->field($data,'Email',100);
        if ($email && !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new SchoolLookupException('Invalid school email',400);
        return [$name,$code,$this->field($data,'Address',1000),$this->field($data,'ContactNumber',15),$email,$this->field($data,'PrincipalName',100)];
    }
    private function date(array $d,string $k): string {
        $v=$this->field($d,$k,10,true); $parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        if (!$parsed || $parsed->format('Y-m-d')!==$v) throw new SchoolLookupException("Invalid $k",400);
        return $v;
    }
    private function transaction(callable $fn): array {
        $this->db->beginTransaction();
        try { $out=$fn(); $this->db->commit(); return $out; }
        catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack();
            if ($e instanceof \PDOException && (string)$e->getCode()==='23000') throw new SchoolLookupException('School code or username already exists / conflicting record',409);
            throw $e;
        }
    }
    public function create(array $actor,array $data): array {
        $this->authorize($actor); $fields=$this->schoolFields($data);
        $first=$this->field($data,'AdminFirstName',100,true); $last=$this->field($data,'AdminLastName',100);
        $username=$this->field($data,'AdminUsername',50,true);
        if (!preg_match('/^[a-zA-Z0-9_.-]+$/D',$username)) throw new SchoolLookupException('Invalid admin username',400);
        $email=$this->field($data,'AdminEmail',100,true);
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new SchoolLookupException('Invalid admin email',400);
        $year=$this->field($data,'AcademicYearName',20,true); $start=$this->date($data,'StartDate'); $end=$this->date($data,'EndDate');
        if ($start>=$end) throw new SchoolLookupException('Academic year end must follow start',400);
        $by=$actor['username']??'System';
        return $this->transaction(function() use ($fields,$first,$last,$username,$email,$year,$start,$end,$by) {
            $q=$this->db->query("SELECT RoleID FROM Tm_Roles WHERE RoleName='client_admin' AND IsActive=1"); $role=$q->fetchColumn();
            if (!$role) throw new \RuntimeException('School administrator role missing');
            // Username is unique; email login must also be unambiguous.
            $q=$this->db->prepare('SELECT 1 FROM Tx_Users WHERE Username=? OR EmailID=?'); $q->execute([$username,$email]);
            if ($q->fetchColumn()) throw new SchoolLookupException('Admin username or email already exists',409);
            $q=$this->db->prepare("INSERT INTO Tm_Schools (SchoolName,SchoolCode,Address,ContactNumber,Email,PrincipalName,Status,IsActive,CreatedBy) VALUES (?,?,?,?,?,?,'Active',1,?)");
            $q->execute([...$fields,$by]); $school=(int)$this->db->lastInsertId();
            $q=$this->db->prepare("INSERT INTO Tm_AcademicYears (AcademicYearName,StartDate,EndDate,SchoolID,IsCurrent,Status,IsActive,CreatedBy) VALUES (?,?,?,?,1,'Active',1,?)");
            $q->execute([$year,$start,$end,$school,$by]); $yearId=(int)$this->db->lastInsertId();
            $password=bin2hex(random_bytes(16));
            $q=$this->db->prepare('INSERT INTO Tx_Users (Username,PasswordHash,FirstName,LastName,EmailID,RoleID,SchoolID,IsActive,IsFirstLogin,CreatedBy) VALUES (?,?,?,?,?,?,?,1,1,?)');
            $q->execute([$username,password_hash($password,PASSWORD_DEFAULT),$first,$last,$email,$role,$school,$by]);
            $uid=(int)$this->db->lastInsertId();
            (new SessionSecurity($this->db))->markTemporary($uid,time());
            return ['SchoolID'=>$school,'AcademicYearID'=>$yearId,'AdminUserID'=>$uid,'credentials'=>['username'=>$username,'password'=>$password,'expiresIn'=>SessionSecurity::TEMP_TTL]];
        });
    }
    public function list(array $actor,array $filters): array {
        $this->authorize($actor); $page=max(1,(int)($filters['page']??1)); $size=min(100,max(1,(int)($filters['pageSize']??20)));
        $where=' WHERE 1=1'; $args=[]; $search=trim((string)($filters['search']??''));
        if ($search!=='') { $where.=' AND (SchoolName LIKE ? OR SchoolCode LIKE ?)'; $args[]='%'.substr($search,0,100).'%'; $args[]=$args[count($args)-1]; }
        if (in_array($filters['active']??null,['0','1'],true)) { $where.=' AND IsActive=?'; $args[]=(int)$filters['active']; }
        $q=$this->db->prepare('SELECT COUNT(*) FROM Tm_Schools'.$where); $q->execute($args); $total=(int)$q->fetchColumn();
        $offset=($page-1)*$size;
        $q=$this->db->prepare('SELECT SchoolID,SchoolName,SchoolCode,Address,ContactNumber,Email,PrincipalName,IsActive,Status FROM Tm_Schools'.$where.' ORDER BY SchoolName,SchoolID LIMIT '.$size.' OFFSET '.$offset);
        $q->execute($args);
        return ['items'=>$q->fetchAll(PDO::FETCH_ASSOC),'total'=>$total,'page'=>$page,'pageSize'=>$size];
    }
    public function update(array $actor,int $id,array $data): array {
        $this->authorize($actor); $fields=$this->schoolFields($data); $by=$actor['username']??'System';
        if (!array_key_exists('IsActive',$data) || !in_array($data['IsActive'],[true,false,0,1],true)) throw new SchoolLookupException('IsActive must be boolean',400);
        $active=(int)$data['IsActive'];
        return $this->transaction(function() use ($id,$fields,$by,$active) {
            $sql='SELECT SchoolID FROM Tm_Schools WHERE SchoolID=?';
            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') $sql.=' FOR UPDATE';
            $q=$this->db->prepare($sql); $q->execute([$id]); if (!$q->fetchColumn()) throw new SchoolLookupException('School not found',404);
            $q=$this->db->prepare('UPDATE Tm_Schools SET SchoolName=?,SchoolCode=?,Address=?,ContactNumber=?,Email=?,PrincipalName=?,IsActive=?,Status=?,UpdatedAt=CURRENT_TIMESTAMP,UpdatedBy=? WHERE SchoolID=?');
            $q->execute([...$fields,$active,$active?'Active':'Inactive',$by,$id]);
            if (!$active) {
                $q=$this->db->prepare('UPDATE Tx_AuthSessions SET RevokedAt=? WHERE RevokedAt IS NULL AND UserID IN (SELECT UserID FROM Tx_Users WHERE SchoolID=?)');
                $q->execute([time(),$id]);
            }
            return ['SchoolID'=>$id,'IsActive'=>$active];
        });
    }
    public function resetAdministrator(array $actor,int $id,int $userId): array {
        $this->authorize($actor);
        return (new PasswordReset($this->db))->reset($actor,$userId,$id,'client_admin');
    }
}
