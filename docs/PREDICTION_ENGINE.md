# Prediction rules

An administrator records a question, eligible chapters, resolution criteria and a UTC close time. Set the deadline ahead of expected spoilers. The submission endpoint checks both deadline and state under a market lock. An administrator can lock early. A closed market accepts no further entries even if a scheduled task has never run.

Each account can submit one positive integer commitment per market, up to one million berries and its available balance. The wallet lock, commitment and debit share one database transaction. Selecting a side opens the entry form; only the confirmation POST commits the berries. Probability is the Yes share of committed berries. Zero participation displays an empty state. The chart reconstructs historical shares from commitments in insertion order.

After locking, an administrator records Yes, No or Cancel and a reason. Cancellation or a result with no winning stake refunds every original commitment. Otherwise winners split the entire pool. In ascending user-ID order, compute the integer floor of the pool times cumulative winning stake divided by all winning stake. Pay each winner the difference between this floor and the preceding floor. Arbitrary-precision multiplication avoids overflow. For a pool of 10,000 with 4,000 on the winning side, 400 winning berries receive a total of 1,000.

Settlement holds the market lock throughout account-ID-ordered wallet updates. A final state disallows settlement replay. Per-wallet reference uniqueness also protects individual credits. Bounty awards, result notifications and a full administrative action history are later increments.
