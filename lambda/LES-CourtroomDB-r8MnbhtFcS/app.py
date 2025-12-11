import sys
import pymysql
import logging
import pymysql.cursors
import json
import os

rds_host = os.environ['rds_host']
name = os.environ['db_username']
password = os.environ['db_password']
db_name = os.environ['db_name']

logger = logging.getLogger()
logger.setLevel(logging.INFO)

try:
    conn = pymysql.connect(host=rds_host,
                           user=name,
                           passwd=password,
                           db=db_name,
                           connect_timeout=5,
                           cursorclass=pymysql.cursors.DictCursor)

except pymysql.MySQLError as e:
    logger.error("ERROR: Unexpected error: Could not connect to MySQL instance.")
    logger.error(e)
    sys.exit()

logger.info("SUCCESS: Connection to RDS MySQL instance succeeded")

def handler(event, context):
    assistant_id = event['assistant_id']
    discussion = event['discussion']
    with conn.cursor() as cursor:
        sql = "INSERT INTO `nexlaw_courtroom_assistant_values` " \
              "(`assistant_id`, `key`, `values`) " \
              "VALUES (%s, %s, %s)"
        cursor.execute(sql, (assistant_id, 'discussion', json.dumps(discussion)))
    
    conn.commit()


