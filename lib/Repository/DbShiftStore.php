<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Repository;

use DateTimeImmutable;
use OCA\FlzAkut\Service\OfficeDayService;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

final class DbShiftStore implements ShiftStore {
    public function __construct(private IDBConnection $db,private OfficeDayService $officeDay) {}

    public function atomic(?int $shiftId, callable $operation): array
    {
        $this->db->beginTransaction();
        try
        {
            if ($shiftId !== null)
            {
                // A portable no-op UPDATE locks the row before workflow reads and validation.
                $qb = $this->db->getQueryBuilder();
                $qb->update('flz_akut_shifts')
                    ->set('id', $qb->createNamedParameter($shiftId, IQueryBuilder::PARAM_INT))
                    ->where($qb->expr()->eq('id', $qb->createNamedParameter($shiftId, IQueryBuilder::PARAM_INT)))
                    ->executeStatement();
            }
            $result = $operation();
            $this->db->commit();
            return $result;
        }
        catch (\Throwable $exception)
        {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function insert(array $shift): array {
        $qb=$this->db->getQueryBuilder(); $values=[];
        foreach($shift as $key=>$value)$values[$key]=$qb->createNamedParameter($this->dbValue($key,$value),$this->dbType($key));
        $qb->insert('flz_akut_shifts')->values($values)->executeStatement();
        return $this->get((int)$this->db->lastInsertId('flz_akut_shifts')) ?? throw new \RuntimeException('Schicht konnte nicht gelesen werden.');
    }
    public function get(int $id): ?array { $qb=$this->db->getQueryBuilder();$row=$qb->select('*')->from('flz_akut_shifts')->where($qb->expr()->eq('id',$qb->createNamedParameter($id,IQueryBuilder::PARAM_INT)))->executeQuery()->fetchAssociative();return $row===false?null:$this->normalize($row); }
    public function update(int $id,array $changes):array{$qb=$this->db->getQueryBuilder();$qb->update('flz_akut_shifts');foreach($changes as $key=>$value)$qb->set($key,$qb->createNamedParameter($this->dbValue($key,$value),$this->dbType($key)));$qb->where($qb->expr()->eq('id',$qb->createNamedParameter($id,IQueryBuilder::PARAM_INT)))->executeStatement();return $this->get($id)??throw new \DomainException('Schicht nicht gefunden.');}
    public function addContact(array $attempt):array{$qb=$this->db->getQueryBuilder();$values=[];foreach($attempt as $key=>$value)$values[$key]=$qb->createNamedParameter($this->dbValue($key,$value),$this->dbType($key));$qb->insert('flz_akut_contacts')->values($values)->executeStatement();return ['id'=>(int)$this->db->lastInsertId('flz_akut_contacts')]+$attempt;}
    public function listContactsForShifts(array $shiftIds):array{if($shiftIds===[])return[];$qb=$this->db->getQueryBuilder();$rows=$qb->select('id','shift_id','assistant_uid','channel','outcome','contacted_at','reason','note')->from('flz_akut_contacts')->where($qb->expr()->in('shift_id',$qb->createNamedParameter(array_values($shiftIds),IQueryBuilder::PARAM_INT_ARRAY)))->orderBy('contacted_at','ASC')->executeQuery()->fetchAllAssociative();return array_map(static function(array $row):array{$row['id']=(int)$row['id'];$row['shift_id']=(int)$row['shift_id'];if($row['contacted_at'] instanceof \DateTimeInterface)$row['contacted_at']=$row['contacted_at']->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM);return$row;},$rows);}
    public function addDpaLog(array $entry):array{$qb=$this->db->getQueryBuilder();$values=[];foreach($entry as $key=>$value)$values[$key]=$qb->createNamedParameter($this->dbValue($key,$value),$this->dbType($key));$qb->insert('flz_akut_dpa_log')->values($values)->executeStatement();return ['id'=>(int)$this->db->lastInsertId('flz_akut_dpa_log')]+$entry;}
    public function listDpaLogForShift(int $shiftId):array{$qb=$this->db->getQueryBuilder();$rows=$qb->select('id','shift_id','assistant_uid','kind','channel','outcome','actor_uid','occurred_at','created_at','capacity_check','capacity_hundredths')->from('flz_akut_dpa_log')->where($qb->expr()->eq('shift_id',$qb->createNamedParameter($shiftId,IQueryBuilder::PARAM_INT)))->orderBy('id','ASC')->executeQuery()->fetchAllAssociative();return array_map(static function(array $row):array{$row['id']=(int)$row['id'];$row['shift_id']=(int)$row['shift_id'];return$row;},$rows);}
    public function listDpaLogForAssistant(string $assistantUid):array{$qb=$this->db->getQueryBuilder();$rows=$qb->select('id','shift_id','assistant_uid','kind','channel','outcome','actor_uid','occurred_at','created_at','capacity_check','capacity_hundredths')->from('flz_akut_dpa_log')->where($qb->expr()->eq('assistant_uid',$qb->createNamedParameter($assistantUid)))->orderBy('id','ASC')->executeQuery()->fetchAllAssociative();return array_map(static function(array $row):array{$row['id']=(int)$row['id'];$row['shift_id']=(int)$row['shift_id'];return$row;},$rows);}
    public function addAudit(array $event):void{$qb=$this->db->getQueryBuilder();$values=[];foreach($event as $key=>$value)$values[$key]=$qb->createNamedParameter($this->dbValue($key,$value),$this->dbType($key));$qb->insert('flz_akut_audit')->values($values)->executeStatement();}
    public function listForBureaux(array $bureauKeys):array{if($bureauKeys===[])return[];$qb=$this->db->getQueryBuilder();$rows=$qb->select('*')->from('flz_akut_shifts')->where($qb->expr()->in('bureau_key',$qb->createNamedParameter(array_values($bureauKeys),IQueryBuilder::PARAM_STR_ARRAY)))->andWhere($qb->expr()->neq('state',$qb->createNamedParameter('split')))->andWhere($qb->expr()->gte('starts_at',$qb->createNamedParameter($this->officeDayStartUtc(),IQueryBuilder::PARAM_DATETIME_IMMUTABLE)))->orderBy('starts_at','ASC')->executeQuery()->fetchAllAssociative();return array_map(fn(array $row):array=>$this->normalize($row),$rows);}
    public function deleteExpired(string $cutoff):int{$qb=$this->db->getQueryBuilder();$rows=$qb->select('id')->from('flz_akut_shifts')->where($qb->expr()->lt('expires_at',$qb->createNamedParameter(new DateTimeImmutable($cutoff),IQueryBuilder::PARAM_DATETIME_IMMUTABLE)))->executeQuery()->fetchFirstColumn();$count=0;$this->db->beginTransaction();try{foreach($rows as $raw){$id=(int)$raw;foreach(['flz_akut_contacts','flz_akut_audit','flz_akut_dpa_log']as$table){$d=$this->db->getQueryBuilder();$d->delete($table)->where($d->expr()->eq('shift_id',$d->createNamedParameter($id,IQueryBuilder::PARAM_INT)))->executeStatement();}$d=$this->db->getQueryBuilder();$count+=$d->delete('flz_akut_shifts')->where($d->expr()->eq('id',$d->createNamedParameter($id,IQueryBuilder::PARAM_INT)))->executeStatement();}$this->db->commit();return$count;}catch(\Throwable $e){$this->db->rollBack();throw$e;}}
    public function retentionCandidates(string $evaluatedAt,int $limit):array{$qb=$this->db->getQueryBuilder();$rows=$qb->select('id','expires_at','state')->from('flz_akut_shifts')->where($qb->expr()->lte('expires_at',$qb->createNamedParameter(new DateTimeImmutable($evaluatedAt),IQueryBuilder::PARAM_DATETIME_IMMUTABLE)))->orderBy('id','ASC')->setMaxResults($limit)->executeQuery()->fetchAllAssociative();return array_map(static fn(array $row):array=>['id'=>(int)$row['id'],'expires_at'=>$row['expires_at'] instanceof \DateTimeInterface?$row['expires_at']->format(DATE_ATOM):(string)$row['expires_at'],'state'=>(string)$row['state']],$rows);}
    public function listDemoShiftIds(string $createdBy,string $demoMarker):array{if($createdBy===''||$demoMarker==='')return[];$qb=$this->db->getQueryBuilder();$rows=$qb->select('id')->from('flz_akut_shifts')->where($qb->expr()->eq('created_by',$qb->createNamedParameter($createdBy)))->andWhere($qb->expr()->eq('source_template_key',$qb->createNamedParameter($demoMarker)))->orderBy('id','ASC')->executeQuery()->fetchFirstColumn();return array_map(static fn(mixed $raw):int=>(int)$raw,$rows);}
    public function deleteShiftsWithDependents(array $ids):int{if($ids===[])return 0;$ids=array_values(array_unique(array_map(static fn(mixed $raw):int=>(int)$raw,$ids)));$count=0;$this->db->beginTransaction();try{foreach($ids as $id){foreach(['flz_akut_contacts','flz_akut_audit','flz_akut_dpa_log']as$table){$d=$this->db->getQueryBuilder();$d->delete($table)->where($d->expr()->eq('shift_id',$d->createNamedParameter($id,IQueryBuilder::PARAM_INT)))->executeStatement();}$d=$this->db->getQueryBuilder();$count+=$d->delete('flz_akut_shifts')->where($d->expr()->eq('id',$d->createNamedParameter($id,IQueryBuilder::PARAM_INT)))->executeStatement();}$this->db->commit();return$count;}catch(\Throwable $e){$this->db->rollBack();throw$e;}}
    // Sichtbarkeitsgrenze am Schichtbeginn: Bürotagbeginn heute (konfiguriert, Standard 6:00 Uhr in der Instanz-Zeitzone) — Schichten, die ab Bürotagbeginn beginnen, bleiben sichtbar; eine Schicht muss vor ihrem Beginn besetzt sein, deshalb zählt starts_at, nicht ends_at
    private function officeDayStartUtc():DateTimeImmutable{return $this->officeDay->startTodayUtc();}
    private function normalize(array $row):array{foreach(['id','parent_shift_id']as$key)if(isset($row[$key]))$row[$key]=(int)$row[$key];$row['informed_asn']=(bool)$row['informed_asn'];foreach(['starts_at','ends_at','mediated_at','hycare_at','paper_at','expires_at']as$key)if($row[$key] instanceof \DateTimeInterface)$row[$key]=$row[$key]->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM);return$row;}
    private function dbValue(string $key,mixed $value):mixed{if($value!==null&&in_array($key,['starts_at','ends_at','mediated_at','hycare_at','paper_at','expires_at','contacted_at','occurred_at','created_at'],true))return (new DateTimeImmutable((string)$value))->setTimezone(new \DateTimeZone('UTC'));return$value;}
    private function dbType(string $key):int|string|null{return match(true){in_array($key,['shift_id','parent_shift_id'],true)=>IQueryBuilder::PARAM_INT,$key==='informed_asn'=>IQueryBuilder::PARAM_BOOL,in_array($key,['starts_at','ends_at','mediated_at','hycare_at','paper_at','expires_at','contacted_at','occurred_at','created_at'],true)=>IQueryBuilder::PARAM_DATETIME_IMMUTABLE,default=>null};}
}
