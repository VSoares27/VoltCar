# VoltCar — Race Setup & Lap Logbook

> **Aplicação web containerizada para registro de telemetria básica, tempos de volta e acertos mecânicos (setups) em circuitos de corrida.**

* **URL de Produção:** `https://voltcar.onrender.com` *(substituir pela URL pública gerada pelo Render após o deploy)*
* **Repositório:** `https://github.com/<usuario-ou-org>/VoltCar`

---

## 1. Visão Geral do Projeto

O **VoltCar** permite que pilotos virtuais e equipes de pista cataloguem seus melhores tempos de volta (`MM:SS.mmm`), compostos de pneus utilizados (`Soft`, `Medium`, `Hard`, `Wet`) e anotações de acerto aerodinâmico e mecânico por circuito e veículo.

O projeto foi arquitetado seguindo práticas modernas de **DevOps, Containerização Segura e Integração/Entrega Contínua (CI/CD)**, operando integralmente dentro de containers Docker orquestrados e expostos sob um único ponto de entrada público.

---

## 2. Arquitetura da Solução

```text
                        [ Navegador / Cliente ]
                                   │
                           HTTPS / Porta 8080
                                   ▼
                    ┌─────────────────────────────┐
                    │      Nginx (Proxy Reverso)  │ ◄── Única porta pública
                    └──────┬───────┬───────┬──────┘
                           │       │       │
            ┌──────────────┘       │       └──────────────┐
            ▼ (/)                  ▼ (/api e /metrics)    ▼ (/prometheus)
┌───────────────────────┐ ┌───────────────────────┐ ┌───────────────────────┐
│   Frontend (React)    │ │  Backend (PHP 8.3)    │ │      Prometheus       │
│  Nginx Unprivileged   │ │    API REST + PDO     │ │   Coleta de Métricas  │
└───────────────────────┘ └───────────┬───────────┘ └───────────────────────┘
                                      │
                                  TCP 5432
                                      ▼
                          ┌───────────────────────┐
                          │   PostgreSQL 16.4     │
                          │   Volume Persistente  │
                          └───────────────────────┘
```

### Justificativa da Stack Tecnológica

* **Proxy Reverso (`Nginx 1.27 Alpine`):** Centraliza o tráfego de entrada em uma única porta pública, eliminando problemas de CORS entre frontend e API e isolando os containers internos.
* **Frontend (`React 19 + Vite`):** Interface reativa e leve servida em produção como arquivos estáticos otimizados via multi-stage build.
* **Backend (`PHP 8.3 CLI Alpine + PDO`):** API REST enxuta sem overhead de frameworks pesados, entregando CRUD completo (`/api/setups`), verificação ativa de saúde (`/api/health`) e métricas no formato OpenMetrics (`/metrics`).
* **Banco de Dados (`PostgreSQL 16.4 Alpine`):** Persistência relacional confiável com `pg_isready` nativo para controle de inicialização (`depends_on: condition: service_healthy`).
* **Monitoramento (`Prometheus v2.54`):** Realiza scraping contínuo das métricas de voltas registradas por composto de pneu diretamente da API.

---

## 3. Estrutura do Repositório

```text
VoltCar/
├── .github/
│   └── workflows/
│       └── ci-cd.yml                  # Pipeline CI/CD (Lint, Testes, GHCR e Deploy Render)
├── backend/
│   ├── src/
│   │   └── index.php                  # API REST (CRUD + /api/health + /metrics)
│   ├── tests/
│   │   └── validation.test.php        # Testes automatizados de validação
│   ├── Dockerfile                     # Imagem PHP 8.3 Alpine não-root + HEALTHCHECK
│   └── .dockerignore                  # Exclusão de testes e arquivos locais
├── db/
│   └── init.sql                       # Schema inicial e seed de dados para dev
├── frontend/
│   ├── src/
│   │   ├── App.jsx                    # Interface React e consumo da API
│   │   ├── App.css                    # Estilização dark-mode
│   │   └── main.jsx                   # Entrypoint Vite
│   ├── Dockerfile                     # Multi-stage build (Node 22 -> Nginx Unprivileged)
│   ├── nginx.spa.conf                 # Roteamento SPA interno
│   └── .dockerignore                  # Exclusão de node_modules e dist
├── monitoring/
│   └── prometheus.yml                 # Configuração de targets do Prometheus
├── nginx/
│   ├── templates/
│   │   └── default.conf.template      # Proxy reverso dinâmico via envsubst
│   └── Dockerfile                     # Imagem Nginx Unprivileged + HEALTHCHECK
├── .env.example                       # Modelo de variáveis de ambiente (sem segredos)
├── .gitignore                         # Proteção contra vazamento de .env e artefatos
├── docker-compose.yml                 # Orquestração base (redes, volumes e healthchecks)
├── docker-compose.dev.yml             # Override para desenvolvimento local
├── docker-compose.prod.yml            # Override para produção com imagens do GHCR
└── README.md                          # Documentação técnica do projeto
```

---

## 4. Segurança e Boas Práticas nos Containers

Todos os `Dockerfiles` customizados do projeto aplicam endurecimento (*hardening*) e otimização de tamanho:

1. **Imagens Base Fixadas e Enxutas:** Uso de tags explícitas baseadas em Alpine (`php:8.3.14-cli-alpine`, `node:22.11.0-alpine`, `nginxinc/nginx-unprivileged:1.27.2-alpine`, `postgres:16.4-alpine`), evitando tags genéricas como `latest`.
2. **Multi-Stage Build no Frontend:** A compilação do bundle React ocorre no estágio `builder` (Node.js) e apenas os arquivos estáticos finais (`/app/dist`) são copiados para a imagem final do Nginx, removendo ferramentas de build e reduzindo a superfície de ataque.
3. **Execução sem Privilégios de `root`:** O container do backend cria e utiliza o usuário dedicado `appuser` (`UID 1000`), enquanto o frontend e o proxy utilizam a imagem oficial `nginx-unprivileged` (rodando como usuário `nginx` na porta `8080`).
4. **Uso de `.dockerignore`:** Impede que diretórios pesados (`node_modules/`), suítes de teste (`tests/`) e arquivos locais (`.env`, `.git`) sejam enviados ao contexto de build.
5. **Healthchecks Ativos:** Todos os serviços definem instruções `HEALTHCHECK` verificando disponibilidade real (conexão PostgreSQL via `SELECT 1` no backend, HTTP `200` no Nginx/Frontend e `pg_isready` no banco).

---

## 5. Como Executar Localmente

### Pré-requisitos

* **Docker** (`24.0+`) e **Docker Compose** (`v2.20+`) instalados.

### Passo 1: Configurar Variáveis de Ambiente

Crie o arquivo `.env` na raiz a partir do modelo versionado:

```bash
cp .env.example .env
```

*(Altere `POSTGRES_PASSWORD` e `GITHUB_REPOSITORY_OWNER` conforme necessário).*

### Passo 2A: Subir em Modo de Desenvolvimento (`dev`)

Neste modo, o código-fonte do PHP e do React é montado via volume para reflexão imediata de alterações, e o banco é populado automaticamente com os dados de exemplo de `db/init.sql`:

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
```

### Passo 2B: Subir em Modo de Produção (`prod`)

Neste modo, nenhuma imagem é construída localmente; o Compose baixa e executa diretamente as imagens versionadas publicadas no **GitHub Container Registry (GHCR)** e expõe apenas a porta do Nginx:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d
```

### Endpoints Disponíveis Localmente

* **Aplicação Web (Frontend):** `http://localhost:8080`
* **API REST (CRUD Setups):** `http://localhost:8080/api/setups`
* **Healthcheck (API + DB):** `http://localhost:8080/api/health`
* **Métricas OpenMetrics:** `http://localhost:8080/metrics`
* **Painel Prometheus:** `http://localhost:8080/prometheus/targets`

Para encerrar os containers:

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml down
```

---

## 6. Pipeline CI/CD e Deploy na Nuvem

O fluxo automatizado em `.github/workflows/ci-cd.yml` é acionado em **Pull Requests** e **pushes na branch `main`**:

1. **Validação Estática e Testes Unitários:**
   * Backend: verificação de sintaxe (`php -l`) e execução da suíte de validação (`php backend/tests/validation.test.php`).
   * Frontend: análise estática com ESLint (`npm run lint`) e compilação de produção (`npm run build`).
2. **Teste de Integração com Containers:**
   * Sobe a stack completa via Docker Compose no runner do GitHub Actions e valida o retorno HTTP `200` de `/api/health` além de um ciclo real de gravação (`POST`) e leitura (`GET`) em `/api/setups`.
3. **Publicação no GHCR (apenas na `main`):**
   * Realiza login no `ghcr.io` utilizando `GITHUB_TOKEN` e publica as imagens `voltcar-backend`, `voltcar-frontend` e `voltcar-nginx` com as tags `:latest` e `:${{ github.sha }}`.
4. **Deploy Automático no Render:**
   * Aciona o *Deploy Hook* configurado nos Secrets do repositório (`RENDER_DEPLOY_HOOK_URL`) e executa um *smoke test* pós-deploy na URL pública de produção.

### Gestão de Segredos

Nenhuma credencial é versionada no repositório. O arquivo `.env` está listado no `.gitignore`, enquanto `.env.example` documenta as chaves necessárias. Em produção, os segredos são injetados via variáveis de ambiente do **Render** e **GitHub Secrets**.

---

## 7. Equipe e Divisão de Contribuições

O desenvolvimento do **VoltCar** foi conduzido de forma colaborativa utilizando fluxo baseado em *feature branches*, **Pull Requests** e revisão cruzada de código antes de cada merge na `main`:

| Integrante | Responsabilidades Principais |
| :--- | :--- |
| **[Alyson Vinícius](https://github.com/Alyson-Vinicius)** | • Arquitetura e orquestração dos ambientes Docker Compose (`docker-compose.yml`, `dev` e `prod`)<br>• Configuração do proxy reverso com Nginx (`nginx/Dockerfile` e `default.conf.template`)<br>• Implementação do monitoramento com Prometheus (`monitoring/prometheus.yml`)<br>• Provisionamento, configuração de rede/variáveis e deploy da aplicação na nuvem (**Render**) |
| **[Victor Soares](https://github.com/VSoares27)** | • Desenvolvimento do backend em PHP 8.3 (API REST CRUD `/api/setups`, `/api/health`, `/metrics` e testes unitários)<br>• Desenvolvimento da interface frontend em React + Vite e seu `Dockerfile` multi-stage<br>• Modelagem e script de inicialização do banco de dados PostgreSQL (`db/init.sql`)<br>• Estruturação da pipeline de CI/CD no GitHub Actions (`.github/workflows/ci-cd.yml`) e publicação no GHCR |
