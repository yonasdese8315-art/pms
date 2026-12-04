@echo off
REM CareStream PMS - Auto Database Backup
REM Saves a dated backup to C:\xampp\htdocs\pms\backups\

set BACKUP_DIR=C:\xampp\htdocs\pms\backups
set MYSQL=C:\xampp\mysql\bin\mysqldump.exe
set DATE_STR=%date:~10,4%-%date:~4,2%-%date:~7,2%

if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

"%MYSQL%" -u root pms > "%BACKUP_DIR%\pms_backup_%DATE_STR%.sql"

echo Backup saved: pms_backup_%DATE_STR%.sql
