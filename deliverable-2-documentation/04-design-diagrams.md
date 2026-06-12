# Design Diagrams

The assignment asks for an Enhanced Entity Relationship Diagram, Context Diagram, Data Flow Diagram, and Use Case Diagram. The source files are in `plantuml/`.

| Diagram | PlantUML file | What it shows |
| --- | --- | --- |
| Enhanced Entity Relationship Diagram | `plantuml/eerd.puml` | Database entities, key attributes, primary/foreign keys, and relationships. |
| Context Diagram | `plantuml/context-diagram.puml` | External actors and the high-level data exchanged with KasiKonnect. |
| DFD Level 0 | `plantuml/dfd-level-0.puml` | The marketplace as one process with main external actors and data stores. |
| DFD Level 1 | `plantuml/dfd-level-1.puml` | The internal processes for users, listings, offers, messages, bookings, disputes, and admin. |
| Use Case Diagram | `plantuml/use-case-diagram.puml` | Buyer, seller, admin, and moderator actions inside the platform. |

## Diagram Assumptions

- Listings use a single-table inheritance approach with the `listing_type` field distinguishing sale, swap, and time-service records.
- A standard user can act as both buyer and seller, depending on the action being performed.
- The moderator actor is treated as a restricted admin role because the database supports permissions through roles.
- Supabase is represented as an external authentication service because the local PHP app still owns marketplace users, roles, listings, bookings, and reports.

