su - root
pswd
pwd
sudo passwd menduser
id menduser
su - root
cd..
cd ..
cd ..
cd ..
cd ..
cd ..
cd ..
ks
ls
cd var
cd www
cd dos
ls
php artisan route:list
logout
cd ..
cd dos
cd html
ls
cd ..
cd ..
ls
cd var
cd www
cd mendms/
ls
php artisan route:list
su - root
ls
psql -U postgres -c "\l"
sudo -u postgres pg_dump ITMajesty2026 > /home/dmsadmin/ITMajesty2026_$(date +%Y%m%d).sql
pg_dump -U postgres -h localhost ITMajesty2026 > /home/menduser/ITMajesty2026_$(date +%Y%m%d).sql
pg_dump -U postgres -h localhost ITMajesty2026 > /home/menduser/ITMajesty2026_$(date +%Y%m%d).sql
psql -U menduser -h localhost -c "\du"
psql -U postgres ITMajesty2026
psql -U menduser -h localhost -c "\du"
PGPASSWORD=ITMajesty2026 pg_dump -U postgres -h 127.0.0.1 ITMajesty2026 > /home/menduser/ITMajesty2026_$(date +%Y%m%d).sql
# Coba database majesty_db dulu (sesuai .env)
PGPASSWORD=ITMajesty2026 pg_dump -U postgres -h 127.0.0.1 majesty_db > /home/menduser/majesty_db_$(date +%Y%m%d).sql
scp menduser@168.231.118.145:/home/menduser/majesty_db_*.sql ./
scp menduser@168.231.118.145:/home/menduser/majesty_db_*.sql ./
