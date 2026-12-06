# Database design

MySQL uses utf8mb4. Canonical usernames and normalized emails have independent unique indexes. Each active wallet has one owner. Deleting an account detaches the wallet and retains its anonymous ledger. Unique ledger references prevent replaying a starting credit.

```mermaid
erDiagram
    USERS ||--|| WALLETS : owns
    WALLETS ||--o{ WALLET_TRANSACTIONS : records
    USERS ||--o{ ENTRIES : authors
    ENTRIES ||--o{ EVIDENCE_IMAGES : illustrates
    ENTRIES ||--o{ COMMENTS : contains
    USERS ||--o{ COMMENTS : posts
    ENTRIES ||--o{ THEORY_VOTES : receives
    ENTRIES ||--o{ BOOKMARKS : saved
    ENTRIES ||--o| MARKETS : describes
    MARKETS ||--o{ PREDICTION_ENTRIES : tracks
    ENTRIES ||--o{ CREW_MEMBERS : contains
```

The five public content types share title, summary, body, category, visibility and publication fields. Prediction-specific data lives in markets. Leaderboards sort accounts by bounty descending, then account ID ascending. Dates are stored in UTC.
