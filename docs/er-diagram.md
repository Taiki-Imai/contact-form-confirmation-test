# お問い合わせフォーム ER図

```mermaid
erDiagram
    categories ||--o{ contacts : "1つのcategoryは複数のcontactを持つ"

    contacts ||--o{ contact_tag : "1つのcontactは複数のcontact_tagを持つ"

    tags ||--o{ contact_tag : "1つのtagは複数のcontact_tagを持つ"

    users {
        bigint id PK
        string name
        string email
        date email_verified_at
        string password
        string remember_token
        date created_at
        date updated_at
    }

    categories {
        bigint id PK
        string content
        date created_at
        date updated_at
    }

    contacts {
        bigint id PK
        bigint category_id FK
        string first_name
        string last_name
        tinyint gender
        string email
        string tel
        string address
        string building
        string detail
        date created_at
        date updated_at
    }

    tags {
        bigint id PK
        string name
        date created_at
        date updated_at
    }

    contact_tag {
        bigint id PK
        bigint contact_id FK
        bigint tag_id FK
        date created_at
        date updated_at
    }
```
