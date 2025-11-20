# Ambev Voting – Módulo de Votação para Drupal

**Desenvolvedor:** William Gomes  

---

## 📌 Descrição Geral

O **Ambev Voting** é um módulo criado para um teste técnico da Ambev que implementa um sistema completo de votação no Drupal.  
Permite criar perguntas, opções, registrar votos, exibir resultados e integrar votações via API protegida.

---

## ✔️ Requisitos

- Drupal 10.x ou 11.x  
- PHP 8.1+  
- MySQL / MariaDB  
- Extensão JSON  
- Permissão de escrita em `sites/default/files`

---

## 🗂️ Entidades Utilizadas

O módulo utiliza quatro entidades principais:

1. **Perguntas** – representam cada votação  
2. **Opções** – alternativas disponíveis  
3. **Votos** – registros individuais com snapshot dos dados  
4. **Resultados agregados** – tabela otimizada para contagem

Essas entidades garantem performance, integridade e histórico confiável dos votos.

---

## 🔐 API

O módulo expõe uma API simples para integração externa (listar perguntas, registrar votos e consultar resultados).

Todas as rotas exigem uma **API Key**, configurada em:

`/admin/config/ambev/voting`

---

## 🛠️ Auditoria

O módulo inclui um sistema de auditoria que:

- Recalcula totais de votos  
- Reconstrói a tabela agregada  
- Sincroniza inconsistências  

A auditoria pode ser executada manualmente no painel administrativo e roda em batch.

---

## 💻 Interface do Usuário

Disponibiliza páginas para:

- Listagem das votações  
- Detalhamento da pergunta  
- Registro do voto  
- Exibição de resultados (quando habilitado)

Usuários logados podem votar e ver sua escolha anterior.