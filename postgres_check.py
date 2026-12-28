import os
import psycopg2

def test_postgres_connection():
    database_url = os.environ.get("DATABASE_URL")

    if not database_url:
        print("POSTGRES CHECK: DATABASE_URL not configured")
        return

    connection = None

    try:
        connection = psycopg2.connect(
            database_url,
            connect_timeout=10
        )

        cursor = connection.cursor()
        cursor.execute("SELECT version();")

        version = cursor.fetchone()[0]

        print("POSTGRES CHECK: CONNECTION SUCCESSFUL")
        print("POSTGRES VERSION:", version.split(",")[0])

        cursor.close()

    except Exception as error:
        print("POSTGRES CHECK: CONNECTION FAILED")
        print("ERROR TYPE:", type(error).__name__)

    finally:
        if connection:
            connection.close()
