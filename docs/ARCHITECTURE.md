# Architecture

Laravel serves HTML and native forms from a single origin. Blade renders the preview's shell, cards and dialogs. Vanilla modules progressively enhance links and forms. MySQL stores community records, accounts and sessions.

```mermaid
flowchart LR
    Browser --> Routes
    Routes --> Middleware
    Middleware --> Controllers
    Controllers --> Eloquent
    Eloquent --> MySQL
    Controllers --> Blade
    Blade --> Browser
```

Public catalog queries apply publication, membership visibility and spoiler restrictions before rendering. Authentication and role middleware protect writes and account screens. The account service creates the user, wallet and initial ledger credit in one transaction.
