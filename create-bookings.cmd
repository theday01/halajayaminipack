@echo off
rem إنشاء 30 حجزًا تجريبيًا بالإنجليزية في قاعدة بيانات الموقع
rem يستعمل نفس منطق أوقات العمل والعطل المعتمد في الموقع
cd /d "%~dp0"
php -r "require 'inc/config.php';require 'inc/content.php';$days=[];$d=new DateTime('today');for($i=0;$i<45&&count($days)<30;$i++){ $ds=$d->format('Y-m-d'); if(day_is_open($ds)&&date_in_horizon($ds))$days[]=$ds; $d->modify('+1 day'); } $n=0;$now=date('H:i');$ins=db()->prepare('INSERT IGNORE INTO bookings (name,phone,cin,bdate,btime) VALUES (?,?,?,?,?)'); foreach($days as $ds){foreach(slots_for($ds) as $t){if($n>=30)break 2;if($ds===date('Y-m-d')&&$t<=$now)continue;$ins->execute(['Test Patient '.str_pad((string)($n+1),2,'0',STR_PAD_LEFT),'06'.str_pad((string)($n+1),8,'0',STR_PAD_LEFT),'AB'.str_pad((string)($n+1),6,'0',STR_PAD_LEFT),$ds,$t]);if($ins->rowCount()>0)$n++;}} echo 'Inserted bookings: '.$n.PHP_EOL;"
pause
