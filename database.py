import os
import sqlite3
from werkzeug.security import generate_password_hash


DATABASE = "data/users.db"


def get_connection():
    os.makedirs(os.path.dirname(DATABASE), exist_ok=True)

    connection = sqlite3.connect(DATABASE)
    connection.row_factory = sqlite3.Row

    return connection


def initialize_database():
    connection = get_connection()

    connection.execute("""
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            username TEXT UNIQUE NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    """)

    # Preserve existing emergency contact information
    existing_columns = {
        row[1] for row in connection.execute(
            "PRAGMA table_info(users)"
        ).fetchall()
    }

    new_columns = {
        "emergency_contact_name": "TEXT",
        "emergency_contact_relationship": "TEXT",
        "emergency_contact_phone": "TEXT",
    }

    for column_name, column_type in new_columns.items():
        if column_name not in existing_columns:
            connection.execute(
                f"ALTER TABLE users ADD COLUMN {column_name} {column_type}"
            )

    # Notifications
    connection.execute("""
        CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            recipient_type TEXT NOT NULL,
            recipient_user_id INTEGER,
            report_id TEXT,
            title TEXT NOT NULL,
            message TEXT NOT NULL,
            is_read INTEGER NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    """)

    connection.commit()
    connection.close()


def create_user(
    full_name,
    username,
    email,
    password,
    emergency_contact_name,
    emergency_contact_relationship,
    emergency_contact_phone
):
    connection = get_connection()

    try:
        hashed_password = generate_password_hash(password)

        connection.execute("""
            INSERT INTO users (
                full_name,
                username,
                email,
                password,
                emergency_contact_name,
                emergency_contact_relationship,
                emergency_contact_phone
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        """, (
            full_name,
            username,
            email,
            hashed_password,
            emergency_contact_name,
            emergency_contact_relationship,
            emergency_contact_phone
        ))

        connection.commit()
        return True

    except sqlite3.IntegrityError:
        return False

    finally:
        connection.close()