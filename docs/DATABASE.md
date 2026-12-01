# Database design (MySQL, InnoDB, utf8mb4)

```mermaid
erDiagram
  users ||--o{ service_requests : "assigned_to"
  users ||--o{ waste_reports : "assigned_to"
  users ||--o{ payments : "initiated_by"
  orders ||--|{ order_items : contains
  products ||--o{ order_items : "sold as"
  orders ||--o{ payments : "paid by"
  users { int id PK  string email UK  string role  string password_hash }
  locations { int id PK  string county  string sub_county  string location  string ward }
  service_requests { int id PK  string ref_code UK  string request_type  string county  string ward  string status }
  waste_reports { int id PK  string ref_code UK  string issue_type  string county  string ward  string status }
  products { int id PK  string name  string category  int unit_price  int stock }
  orders { int id PK  string ref_code UK  int total_amount  int amount_paid  string status }
  order_items { int id PK  int order_id FK  int product_id FK  int quantity  int unit_price }
  payments { int id PK  string public_ref UK  int order_id FK  int amount  string status  string mpesa_receipt }
  education_topics { int id PK  string title  string category  text content }
  login_attempts { int id PK  string email  string ip }
```
Full DDL: `database/schema.mysql.sql`. Notes: guest submissions need no account (proposal's nullable user FK); order items store the name and price at purchase time; prices are re-computed on the server; `CHECK (unit_price BETWEEN 20 AND 2500)`.
