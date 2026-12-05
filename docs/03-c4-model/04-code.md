# C4 Level 4: Code, core domain model

This level shows the core entities and their relations, as the migrations and models define them. Framework tables (jobs, cache, tokens, permissions) and the settings table are left out. It is for developers.

```mermaid
classDiagram
    class Branch {
        +int id
        +string name
        +string code
    }
    class Product {
        +int id
        +string name
        +string sku
        +decimal price
        +bool is_active
    }
    class Inventory {
        +int product_id
        +int branch_id
        +int quantity
    }
    class StockMovement {
        +string type
        +int quantity
        +int balance_after
        +string reference_type
        +int reference_id
    }
    class Customer {
        +string name
        +string status
        +timestamp last_purchase_at
        +int total_orders
        +decimal total_spent
    }
    class Employee {
        +int user_id
        +int branch_id
        +int kpi_score
    }
    class Sale {
        +string invoice_number
        +string status
        +decimal subtotal
        +decimal tax
        +decimal total
        +timestamp sold_at
    }
    class SaleItem {
        +int quantity
        +decimal unit_price
        +decimal line_total
    }
    class CustomerAssignment {
        +string status
        +timestamp assigned_at
        +timestamp recovered_at
    }
    class KpiEvent {
        +int points
        +string reason
    }
    class InvoiceSequence {
        +int branch_id
        +int year
        +int last_number
    }

    Branch "1" --> "*" Inventory : holds
    Product "1" --> "*" Inventory : stocked as
    Inventory "1" --> "*" StockMovement : recorded by
    Branch "1" --> "*" Sale : records
    Customer "1" --> "*" Sale : places
    Employee "1" --> "*" Sale : sells
    Sale "1" *-- "1..*" SaleItem : contains
    Product "1" --> "*" SaleItem : sold as
    Customer "1" --> "*" CustomerAssignment : recovery flow
    Employee "1" --> "*" CustomerAssignment : assigned to
    CustomerAssignment "1" --> "0..1" KpiEvent : credited once
    Employee "1" --> "*" KpiEvent : earns
    Branch "1" --> "*" InvoiceSequence : numbers
```

## Elements

| Element | Type | Key fields | Notes |
|---------|------|-----------|-------|
| Branch | Entity | `name`, `code` | Each branch has its own stock and invoice numbers. |
| Product | Entity | `name`, `sku` (unique), `price`, `is_active` | Price is changed without affecting past sales. |
| Inventory | Entity | `quantity` (`CHECK >= 0`) | A cache of the stock ledger, per product and branch. |
| StockMovement | Entity | `type`, `quantity` (signed), `balance_after` | Append-only ledger. Types: purchase, sale, adjustment, return. |
| Customer | Entity | `status` (active, lost, recovered), purchase totals | `email` is optional and unique. |
| Employee | Entity | `user_id`, `branch_id`, `kpi_score` | `kpi_score` is a cache of KPI events. |
| Sale | Entity | `invoice_number` (unique), `subtotal`, `tax`, `total`, `sold_at` | Totals are set when the sale is recalculated. |
| SaleItem | Entity | `quantity`, `unit_price` (snapshot), `line_total` | Keeps the price at sale time. |
| CustomerAssignment | Entity | `status` (pending, contacted, recovered, expired), `recovered_at` | Only one open assignment is allowed per customer. |
| KpiEvent | Entity | `points`, `reason`, `assignment_id` (unique) | Append-only ledger of KPI points. |
| InvoiceSequence | Entity | `year`, `last_number` | Locked row that gives the next invoice number. |

**Evidence:** `backend/database/migrations/` (the `2026_07_27_0800*` migrations), `backend/app/Domain/Inventory/Enums/StockMovementType.php`, `backend/app/Domain/Crm/Enums/AssignmentStatus.php`, `README.md` (data model)
