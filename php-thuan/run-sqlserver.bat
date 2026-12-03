@echo off
cd /d "%~dp0"
echo Dang khoi chay NewLife PHP Thuan (SQL Server) tai http://127.0.0.1:8000 ...
php -d extension=odbc -d upload_max_filesize=20M -d post_max_size=25M -S 127.0.0.1:8000 -t public

