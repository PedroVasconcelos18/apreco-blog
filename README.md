# apreco-blog

Blog do A.preço: WordPress sobre [Bedrock](https://roots.io/bedrock/), banco SQLite
em arquivo, rodando no Railway e servido em `apreco.app/blog` pelo Worker da
landing (repo `apreco`).

Copiado do `alab-wordpress`, como o playbook manda para blog ao lado de landing
sem backend. O desenho e as armadilhas (§4.x) estão no playbook, no repo da A.lab:
`alab-lp/playbook-produto-em-wordpress.md`. Este README é a operação, e só
registra o que é diferente aqui.

---

## No ar

| | |
| --- | --- |
| Projeto Railway | `apreco-blog` (próprio, como o `bora-blog`) |
| Serviço | `blog`, buildando de `PedroVasconcelos18/apreco-blog@main` |
| Origem | `blog-production-da4c2c23.up.railway.app` |
| Volume | `apreco-blog-dados` em `/data`, 5 GB |
| Admin | usuário `apreco`, e-mail `contato@apreco.app` |

Provisionado em 2026-12-18; `APRECO_PROVISIONAR`, `APRECO_ADMIN_*` e
`APRECO_TITULO` já removidas, e o redeploy seguinte confirmou que o banco
sobrevive (`idioma ja definido`, sem reinstalar).

🔴 **O push não dispara deploy.** A CLI recusou conectar o repo sem `--branch`
(`Unauthorized`) — o GitHub App do Railway não enxerga `apreco-blog`. Até
liberar em *GitHub › Settings › Applications › Railway › Repository access*,
deploy é manual:

```bash
cd ~/projects/apreco-blog && railway service redeploy --service blog --from-source --yes
```

⚠️ `railway volume add` cria o volume como `blog-volume` — o nome que o §2
proíbe. Foi renomeado na hora (`railway volume update -v blog-volume -n
apreco-blog-dados`); o rename por ID não funciona na CLI 5.26.

---

## Topologia

```text
apreco.app/*          → landing (Cloudflare Worker + assets, repo apreco)
apreco.app/blog/*     → este serviço (Railway), via fetch() no mesmo Worker
www.apreco.app/blog/* → 301 para o apex
```

**A diferença para os outros blogs: não há Vercel.** O `/blog` é um `fetch()` no
`src/index.js` da landing, que reproduz o contrato do rewrite da Vercel (§4.10):
tira o prefixo `/blog` e manda o `Host` da origem. O `config/application.php`
reconstrói host e prefixo a partir do `WP_HOME` — sem mudança nenhuma em relação
ao `alab-wordpress`.

| | |
| --- | --- |
| Host canônico | **`apreco.app`** (apex), o mesmo do `<link rel=canonical>` da landing |
| `www` no `/blog` | 301 para o apex no Worker. Sem isso o §4.11 volta: REST do WordPress cross-origin e preflight quebrado |
| Origem | `BLOG_ORIGEM` em `apreco/cloudflare.config.ts` (`bindings.text`) |
| `runWorkerFirst` | inclui `/blog` e `/blog/*` — senão o 404 de assets responde antes do Worker (§4.4) |
| Redirect | `redirect: "manual"` no fetch: o 302 do login tem que chegar no navegador |

| | |
| --- | --- |
| Core, plugins e tema-pai | Composer (`composer.json` + lock), instalados no build |
| Banco | SQLite em `/data/database/.ht.sqlite` (volume) |
| Uploads, plugins, temas, idiomas | no volume, symlink a partir de `web/app` (§4.18) |
| Docroot | `web/` |

---

## Rodar local

Container, não `php -S` (§8 do playbook).

```bash
bin/subir-local.sh                         # http://localhost:8080
PORTA=8090 bin/subir-local.sh              # se a 8080 estiver ocupada
bin/subir-local.sh --limpo                 # apaga o volume: volta ao primeiro boot
bin/verificar-blog.sh http://localhost:8080 pt-BR noindex
```

**Com a landing na frente** — o teste que vale, porque é o contrato de produção:

```bash
PORTA=8090 WP_HOME=http://localhost:5180/blog bin/subir-local.sh
# no repo apreco, troque temporariamente BLOG_ORIGEM para http://localhost:8090
npm run dev -- --port 5180
bin/verificar-blog.sh http://localhost:5180/blog pt-BR noindex
```

⚠️ O `.dev.vars` **não** sobrescreve `bindings.text` no `cf dev` (medido). Por
isso a troca manual da origem — e não commite o `localhost`.

⚠️ Blog sem post nenhum dá 404 em `sitemap_index.xml`: o Rank Math não monta
índice vazio. O provisionamento apaga o conteúdo de exemplo (§4.19), então o
verificador só passa no sitemap depois do primeiro post publicado.

---

## Subir no Railway (primeira vez)

1. **Serviço no Railway** a partir de `PedroVasconcelos18/apreco-blog@main`. Lê o
   `railway.json` e builda pelo `Dockerfile`. **Confirme que o push dispara
   deploy** (§3) — se a CLI só conectar com `--branch`, libere o repo no GitHub
   App do Railway.
2. **🔴 Volume `apreco-blog-dados` em `/data`**, antes do primeiro deploy. Nome
   único no Railway inteiro (§2) — nunca `blog-volume`.
3. **Variáveis** (salts novas de https://roots.io/salts.html):

   ```bash
   DB_ENGINE=sqlite
   DB_DIR=/data/database/
   WP_ENV=production
   WP_HOME=https://apreco.app/blog
   WP_SITEURL=https://apreco.app/blog/wp
   APRECO_LOCALE=pt_BR
   APRECO_TIMEZONE=America/Sao_Paulo
   APRECO_PROVISIONAR=1
   APRECO_ADMIN_USER=...  APRECO_ADMIN_SENHA=...  APRECO_ADMIN_EMAIL=...
   AUTH_KEY=... (as 8)
   ```

   `APRECO_APP_URL` fica **fora** (a CLI rejeita valor vazio; ausente = vazio =
   correto em produção). Sem `healthcheckPath` (§4.8). Uma réplica só.
4. **Deploy.** O log termina em `apreco-blog: provisionado.` O provisionamento
   apaga "Sample Page"/"Hello world" e preenche a tagline.
5. **Remova** `APRECO_PROVISIONAR`, `APRECO_ADMIN_*`.
6. **Aponte o `/blog`:** no repo `apreco`, troque `BLOG_ORIGEM` pelo domínio real
   do serviço e `npm run deploy`. O mesmo deploy publica `robots.txt` e o
   `sitemap.xml` da raiz (§4.19).
7. `bin/verificar-blog.sh` (default: `https://apreco.app/blog`), e **clique** no
   menu (§4.5).

### Contas de leitor

**Ligadas desde 2026-12-18.** Comentar e curtir exigem conta; o post mostra a
caixa "Entrar / Criar conta" (`mu-plugins/apreco-acesso.php`) no lugar do
"Você precisa fazer o login" do core. O leitor nunca vê o wp-admin (§4.17).

| | |
| --- | --- |
| Envio | API do Resend, não SMTP (§4.14) — `mu-plugins/apreco-email.php` |
| Conta Resend | a da A.lab, domínio `apreco.app` verificado (região `sa-east-1`) |
| Registros DNS | `resend._domainkey`, `send` (MX + TXT) e `rsend` na zona `apreco.app` da Cloudflare — o MX do apex continua sendo o Email Routing do `contato@` |
| Chave | `APRECO_RESEND_CHAVE`: chave `apreco-blog`, só envio e só para `apreco.app` |
| Remetente | `nao-responda@apreco.app` |

Testado em produção: cadastro → e-mail entregue (`delivered@resend.dev`) com
link no domínio público → senha definida → login cai em `/blog/`, sem barra de
admin, e `/blog/wp/wp-admin/` digitado devolve para o blog. Cada cadastro
também avisa `contato@apreco.app` ("Registro de novo usuário"), padrão do core.

---

## Backup

```bash
cd ~/projects/apreco-blog       # ← o railway volume usa o projeto do diretório atual
railway status                  # confirme o projeto
railway volume files -v apreco-blog-dados download /database/.ht.sqlite ./backup-$(date +%F).sqlite
sqlite3 backup-*.sqlite "PRAGMA integrity_check;"
sqlite3 backup-*.sqlite "SELECT user_login, user_email FROM wp_users;"
```

---

## O que foi medido na criação (17/12/2026)

Container local, atrás do Worker da landing rodando local:

- `bin/verificar-blog.sh` 14/14 pelo proxy e 15/15 direto.
- `redirect_to` do wp-admin sai `http://localhost:5180/blog/wp/wp-admin/` — host
  **e** prefixo públicos (§4.10).
- Login pelo proxy volta para o post; curtida grava pelo REST (§4.17).
- Clique em "Como funciona" sai do blog e cai em `/#como` da landing (§4.5).
- `pt-BR`, data `17 de dezembro de 2026`, categoria "Sem categoria" (§4.12, §4.13).
- Plugin instalado pelo painel e o banco sobrevivem a rebuild + container novo (§4.18).
- Nenhum token de cor morto (§4.15); 404 igual à da landing, título em português.

Um bug do verificador herdado do `alab-wordpress` foi corrigido aqui: o teste de
canonical passava **sem canonical** (Rank Math não emite com `noindex`, e o
prefixo vazio casava com qualquer coisa). Agora só julga onde a página é
indexável e exige `href="<BASE>"`.

## Não feito

- Modo escuro: a landing tem, o blog não (o `bora-blog` também não).
- Staging.
