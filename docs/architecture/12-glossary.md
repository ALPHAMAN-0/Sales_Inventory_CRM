# 12. Glossary

| Term | Meaning in this system | Where it is used |
|------|------------------------|------------------|
| Branch | A location that holds its own stock and issues its own invoice numbers. | `backend/app/Domain/Support/Models/Branch.php` |
| Product | A catalog item with a unique SKU, a price and an active flag. | `backend/app/Domain/Catalog/Models/Product.php` |
| Inventory | Current quantity of one product in one branch. Cache of the ledger. | `backend/app/Domain/Inventory/Models/Inventory.php` |
| Stock movement | One signed row in the append-only stock ledger. | `backend/app/Domain/Inventory/Models/StockMovement.php` |
| Sale | A completed checkout with line items and a total. | `backend/app/Domain/Sales/Models/Sale.php` |
| Sale item | One product line of a sale, with a price snapshot. | `backend/app/Domain/Sales/Models/SaleItem.php` |
| Invoice number | `INV-<year>-<branch>-<sequence>`, unique per branch and year. | `backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php` |
| Customer | A buyer with purchase aggregates and a lifecycle status. | `backend/app/Domain/Crm/Models/Customer.php` |
| Lost customer | An active customer with no purchase past the threshold. | `backend/app/Console/Commands/DetectLostCustomers.php` |
| Assignment | A lost customer handed to one employee for recovery. Starts `pending`. | `backend/app/Domain/Crm/Models/CustomerAssignment.php` |
| Recovery | A purchase by an assigned customer that closes the assignment. | `backend/app/Domain/Crm/Services/KpiService.php` |
| KPI event | One ledger row that credits points to an employee. | `backend/app/Domain/Crm/Models/KpiEvent.php` |
| KPI score | Sum of KPI points for one employee. Cache of the KPI ledger. | `backend/app/Domain/Crm/Models/Employee.php` |
| Ledger | Append-only history. The source of truth for stock and KPI. | `docs/adr/0005-append-only-ledgers-with-rebuildable-counters.md` |
| Price snapshot | The unit price copied onto a sale item at sale time. | `backend/app/Domain/Sales/Actions/CreateSaleAction.php` |
| Sanctum | Laravel package for SPA session cookies and API tokens with abilities. | `backend/config/sanctum.php` |
| Ability | A permission string on an API token, such as `store:read`. | `backend/routes/api.php` |
| Policy | A Laravel class that answers yes or no for one action on one model. | `backend/app/Policies/` |
| Feed | The read-only product list for the third-party store. | `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php` |
| After commit | A listener runs only after the database transaction has committed. | `backend/app/Domain/Sales/Events/SaleCompleted.php` |
| Rebuild | A command that recomputes a cached counter from its ledger. | `backend/app/Console/Commands/RebuildInventory.php`, `backend/app/Console/Commands/RebuildKpi.php` |
