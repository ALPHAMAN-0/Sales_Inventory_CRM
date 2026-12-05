---
status: accepted
date: 2026-07-27
decision-makers: project maintainers
---

# Gap-free invoice numbers per branch and year from a locked sequence table

## Context and Problem Statement

Each sale gets an invoice number that must be unique across the system. Each branch issues its own invoices, and numbering restarts every year. Two sales can be recorded at the same moment in one branch. How should the system generate invoice numbers so that they are unique and have no gaps within a branch and year?

## Decision Drivers

* Invoice numbers are unique across all branches.
* The sequence has no gaps within a branch and year.
* The number is created in the same transaction as the sale, so a rolled-back sale does not use a number.

## Considered Options

* A sequence row per branch and year, locked inside the sale transaction
* The database auto-increment column
* Random identifiers (UUIDs)

## Decision Outcome

Chosen option: "A sequence row per branch and year, locked inside the sale transaction", because the row lock makes concurrent sales in one branch take numbers one after another, and a rolled-back sale rolls back the increment too.

### Consequences

* Good, because numbers are unique and gap-free within a branch and year.
* Good, because the number and the sale commit or roll back together.
* Bad, because sales in one branch wait on the sequence row while it is locked.
* Bad, because the branch id is part of the number, so the format depends on the branch.

### Confirmation

`InvoiceNumberGenerator::next()` locks the `invoice_sequences` row for the branch and year (`backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php`). Its docblock requires that the call run inside the sale transaction, and `CreateSaleAction` calls it there. The table is in `backend/database/migrations/2026_07_27_080011_create_invoice_sequences_table.php`. The format is `INV-<year>-<branch>-<sequence>` (`backend/config/crm.php`, `invoice.prefix`).

## Pros and Cons of the Options

### Database auto-increment column

* Good, because it is simple and fast.
* Bad, because it is one sequence for the whole table. It cannot restart per branch and year, and it can leave gaps after a rollback (inferred).

### Random identifiers (UUIDs)

* Good, because there is no contention on a sequence.
* Bad, because the numbers are not sequential for people and cannot be checked for gaps (inferred).

## More Information

Backfilled on 2026-12-06 from the code. Evidence: `backend/app/Domain/Sales/Services/InvoiceNumberGenerator.php`, `backend/app/Domain/Sales/Actions/CreateSaleAction.php`, `backend/database/migrations/2026_07_27_080011_create_invoice_sequences_table.php`, `backend/config/crm.php`. The date is the date of the first commit that added `InvoiceNumberGenerator.php`. The original decision date is unknown. The original reasoning was not recorded; points marked (inferred) are reconstructed.
