# C4 Deployment: local Docker Compose setup

This supplementary diagram shows where the containers run in the local Docker Compose setup. The repository has no production deployment files, so only the local setup is drawn. It is for developers and operators.

```mermaid
flowchart TB
    subgraph host ["Developer machine [Deployment node: Docker with Compose]"]
        subgraph appNode ["Application containers [Deployment node: Docker containers]"]
            spaI["<b>React SPA</b><br/>[Container: Vite dev server, port 5173]"]
            webI["<b>Nginx Web Server</b><br/>[Container: nginx, port 8000]"]
            apiI["<b>Laravel API</b><br/>[Container: php-fpm 8.4]"]
            queueI["<b>Queue Worker</b><br/>[Container: queue:work]"]
            schedI["<b>Scheduler</b><br/>[Container: schedule:work]"]
        end
        subgraph dataNode ["Data containers [Deployment node: Docker containers]"]
            dbI[("<b>MySQL Database</b><br/>[Container: MySQL 8.0, port 3306]")]
            redisI[("<b>Redis</b><br/>[Container: Redis 7, port 6379]")]
            mailI["<b>Mailpit</b><br/>[Container: SMTP sink, ports 1025 and 8025]"]
        end
    end

    spaI -->|"Calls the API on port 8000<br/>[HTTP]"| webI
    webI -->|"Passes PHP requests on port 9000<br/>[FastCGI]"| apiI
    apiI -->|"Reads and writes<br/>[SQL, port 3306]"| dbI
    apiI -->|"Caches and queues on<br/>[Redis, port 6379]"| redisI
    queueI -->|"Takes jobs from<br/>[Redis]"| redisI
    queueI -->|"Sends mail to<br/>[SMTP, port 1025]"| mailI
    schedI -->|"Flags lost customers in<br/>[SQL]"| dbI

    classDef c4container fill:#438dd5,stroke:#2e6295,color:#ffffff
    style host fill:none,stroke:#444444
    style appNode fill:none,stroke:#444444,stroke-dasharray:5 5
    style dataNode fill:none,stroke:#444444,stroke-dasharray:5 5
    class spaI,webI,apiI,queueI,schedI,dbI,redisI,mailI c4container
```

Legend: the nodes are the Compose services. Production hosting is not known from the repository. Mailpit is the default SMTP target, and a real SMTP server can replace it through `MAIL_HOST`.

## Elements

| Element | Type | Technology | Responsibility |
|---------|------|------------|----------------|
| Developer machine | Deployment node | Docker with Compose | Runs all services with `docker compose up -d --build`. |
| Application containers | Deployment node | Docker containers | The SPA dev server, nginx, php-fpm, the queue worker and the scheduler. |
| Data containers | Deployment node | Docker containers | MySQL, Redis and Mailpit. |

**Evidence:** `docker-compose.yml`, `docker/php/Dockerfile`, `docker/nginx/default.conf`, `README.md`
