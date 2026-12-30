# Architecture

Apache serves Laravel's public entry point. Laravel authenticates database-backed sessions and applies active-account, role and request-access checks. Inertia returns HTML for initial renders and page props for navigation; Vite compiles React and Tailwind to static assets. Business workflows persist through Laravel transactions. InnoDB is the production target; SQLite supports fast local setup and automated tests.

Request, dispatch and receipt records are separate. Item quantities and catalogue snapshots are historical facts. The dashboard and reporting use persisted requests, not mock statistics. Reports aggregate across materials only when units match, and exports use the displayed filters. In-app notifications and queued email are separate from the business transaction. cPanel cron invokes the scheduler; it runs a bounded worker with overlap protection.

Access is split between branch, HR and super administrator. Branch identities come from accounts; typed employee names are declared identities. There is no inventory, purchasing, billing or public registration.
