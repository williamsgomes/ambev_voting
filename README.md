# Ambev Voting - Módulo de Sistema de Votação em Drupal

Projeto de backend em Drupal para o teste técnico da Ambev.  

Ele oferece:

- Interface interna para usuários autenticados em `/vote`.
- Entidades customizadas para perguntas, opções e votos.
- Tabela agregadora de resultados (`ambev_voting_results`).
- API externa autenticada por API Key para integração com outros sistemas.

> Foco 100% em backend: entidades, serviços, API, regras de negócio e boas práticas de Drupal.

---

## 1. Requisitos

- Lando instalado
- Docker instalado e em execução

---

## 2. Subindo o ambiente com Lando

Na raiz do projeto (onde está o `.lando.yml`) rode pelo terminal:
> lando start

Instalar dependências PHP:
> lando composer install

Importe o banco de dados:
> lando db-import db/ambev_voting.sql

Limpar os caches do Drupal (recomendado):
> lando drush cr

Ver informações do projeto (URL, portas, etc):
> lando info

