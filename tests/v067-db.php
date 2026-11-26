<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
require __DIR__.'/../landicy-private/src/bootstrap.php';
if(getenv('LANDICY_TEST_DB067')!=='1')throw new RuntimeException('Explicit isolated SQL test opt-in required.');
$expected=getenv('LANDICY_TEST_DB_NAME');if(!$expected||query('SELECT DATABASE()')->fetchColumn()!==$expected)throw new RuntimeException('Exclusive LandiCy database verification required.');
$table='landicy_test067_names_'.bin2hex(random_bytes(5));if(!preg_match('/^landicy_test067_names_[a-f0-9]{10}$/D',$table))throw new RuntimeException('Test table scope');
$count=0;function sqlCheck067(bool $ok,string $label):void{global $count;if(!$ok)throw new RuntimeException($label);$count++;echo "PASS $label\n";}
foreach(['utf8mb4'=>'utf8mb4_unicode_ci','latin1'=>'latin1_swedish_ci'] as $charset=>$collation){
try{
 query('CREATE TEMPORARY TABLE `'.$table.'` (id INT PRIMARY KEY,name VARCHAR(120) CHARACTER SET '.$charset.' COLLATE '.$collation.' NOT NULL)');
 query('INSERT INTO `'.$table.'` (id,name) VALUES (?,?)',[1,'Comunidad — copia']);
 $sql=str_replace('UPDATE sites ','UPDATE `'.$table.'` ',LandiCy\SiteIdentity::UPDATE_SQL);
 sqlCheck067(query($sql,['herUX',1,'Comunidad — copia'])->rowCount()===1,'Rename SQL updates the intended synthetic row');
 sqlCheck067(query($sql,['Lost update',1,'herux'])->rowCount()===0,'Binary comparison rejects stale case despite case-insensitive collation');
 sqlCheck067(query($sql,['Lost update',1,'Comunidad — copia'])->rowCount()===0,'Stale previous name cannot overwrite a new name');
 $name=LandiCy\SiteIdentity::name("Diseño O'Reilly <UX>");sqlCheck067(query($sql,[$name,1,'herUX'])->rowCount()===1,'Unicode and quotes are bound as data');
 sqlCheck067(query('SELECT name FROM `'.$table.'` WHERE id=1')->fetchColumn()===$name,'Stored Unicode name matches submitted value');
 sqlCheck067((int)query('SELECT COUNT(*) FROM `'.$table.'`')->fetchColumn()===1,'Only the synthetic row exists in the test table');

}finally{query('DROP TEMPORARY TABLE IF EXISTS `'.$table.'`');}

}
echo "$count isolated SQL rename checks PASS\n";
