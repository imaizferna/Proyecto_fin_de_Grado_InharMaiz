#!/bin/bash
# scripts/backup_db.sh

TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/www/html/backups"

mkdir -p $BACKUP_DIR

# Realizar mysqldump dentro del contenedor db
docker exec trabajodefindegradoinhar-db-1 mysqldump -u weather_user -pweather_pass weather_db > $BACKUP_DIR/backup_$TIMESTAMP.sql

# Comprimir (opcional)
gzip -f $BACKUP_DIR/backup_$TIMESTAMP.sql

# Eliminar backups de más de 7 días (el nombre tiene fecha)
find $BACKUP_DIR -name "backup_*.sql.gz" -mtime +7 -delete