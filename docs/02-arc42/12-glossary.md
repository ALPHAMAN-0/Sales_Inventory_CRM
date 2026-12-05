# 12. Glossary

Terms as the code uses them, sorted A to Z. Acronyms used in these docs are listed too.

| Term | Definition | Where it is used |
|------|------------|------------------|
| ADR | Architecture decision record. One file per significant decision. | `docs/04-adr/` |
| Ability | A permission string on a Sanctum API token, such as `store:read`. | `backend/routes/api.php` |
| After commit | A listener runs only after the database transaction has committed. | `backend/app/Domain/Sales/Events/SaleCompleted.php` |
| arc42 | A 12-section template for software architecture documentation. | `docs/02-arc42/` |
| Assignment | A lost customer handed to one employee for recovery. Starts as `pending`. | `backend/app/Domain/Crm/Models/CustomerAssignment.php` |
| Branch | A location that holds its own stock and issues its own invoice numbers. | `backend/app/Domain/Support/Models/Branch.php` |
| C4 | A model of diagrams at four zoom levels: context, container, component and code. | `docs/03-c4-model/` |
| Customer | A buyer with purchase totals and a lifecycle status (active, lost, recovered). | `backend/app/Domain/Crm/Models/Customer.php` |
| Feed | The read-only product list for the third-party store. | `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php` |
| Inventory | The current quantity of one product in one branch. A cache of the stock ledger. | `backend/app/Domain/Inventory/Models/Inventory.php` |
| Invoice number | Unique per branch and year, in the form `INV-<year>-<branch>-<sequence>`. | `backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php` |
| KPI event | One ledger row that gives points to an employee for a recovery. | `backend/app/Domain/Crm/Models/KpiEvent.php` |
| KPI score | The sum of KPI points of one employee. A cache of the KPI ledger. | `backend/app/Domain/Crm/Models/Employee.php` |
| Ledger | Append-only history. The source of truth for stock and KPI. | [ADR-0005](../04-adr/0005-append-only-ledgers-with-rebuildable-counters.md) |
| Lost customer | An active customer with no purchase within the threshold. | `backend/app/Console/Commands/DetectLostCustomers.php` |
| MADR | Markdown Architectural Decision Records, the ADR format used here. | `docs/04-adr/template.md` |
| Policy | A Laravel class that answers yes or no for one action on one model. | `backend/app/Policies/` |
| Price snapshot | The unit price copied onto a sale item at sale time. | `backend/app/Domain/Sales/Actions/CreateSaleAction.php` |
| Recovery | A purchase by an assigned customer that closes the assignment. | `backend/app/Domain/Crm/Services/KpiService.php` |
| Rebuild | A command that recomputes a cached counter from its ledger. | `backend/app/Console/Commands/RebuildInventory.php`, `backend/app/Console/Commands/RebuildKpi.php` |
| Re-engagement | A queued offer by email, and by SMS when configured, to lost customers. | `backend/app/Domain/Crm/Notifications/ReengagementOffer.php` |
| RTM | Requirements traceability matrix. Maps each requirement to design, code and tests. | `docs/05-rtm/README.md` |
| Sale | A completed checkout with line items and a total. | `backend/app/Domain/Sales/Models/Sale.php` |
| Sale item | One product line of a sale, with a price snapshot. | `backend/app/Domain/Sales/Models/SaleItem.php` |
| Sanctum | Laravel package for SPA session cookies and API tokens with abilities. | `backend/config/sanctum.php` |
| Stock movement | One signed row in the append-only stock ledger. | `backend/app/Domain/Inventory/Models/StockMovement.php` |
