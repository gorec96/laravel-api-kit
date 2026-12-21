# Laravel API Kit

[![tests](https://github.com/gorec96/laravel-api-kit/actions/workflows/tests.yml/badge.svg)](https://github.com/gorec96/laravel-api-kit/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%20%7C%208.5%20%7C%208.6-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHPStan](https://img.shields.io/badge/PHPStan-level%20max-2A5EA7)
![Type coverage](https://img.shields.io/badge/type%20coverage-100%25-brightgreen)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue)](LICENSE)

[English](README.md) · **Italiano**

Uno starter kit solo API per Laravel 13: il backend da cui parto per ogni progetto. Autenticazione con token, risposte JSON:API, un test per ogni endpoint e le regole che lo tengono così, scritte nero su bianco perché le seguano sia le persone sia gli agenti AI.

Niente frontend, niente Blade, niente Vite. Tutto ciò che è opzionale (ruoli e permessi, un server MCP, il Laravel AI SDK) è una [feature](#feature) nella sua cartella: un nuovo progetto tiene quelle che gli servono e le altre vengono eliminate senza lasciare tracce.

## Come è fatto

Ogni principio rimanda al file o al controllo che lo fa rispettare:

| Principio | Cosa significa qui | Dove vederlo |
| --- | --- | --- |
| **Rigoroso dalla prima riga** | `strict_types` e classi `final` ovunque, Larastan a livello max con le strict rules, type coverage al 100%, Rector e Pint in modalità di controllo | [`composer.json`](composer.json) (`composer test`), [`phpstan.neon`](phpstan.neon), [`pint.json`](pint.json) |
| **Il database è già stato rubato** | Si salva solo ciò senza cui una feature non funziona, mai un segreto in chiaro, nulla esposto per default, tutto cancellato insieme all'account | [`.ai/guidelines/data.blade.php`](.ai/guidelines/data.blade.php), [`ProfileTest`](tests/Feature/Settings/ProfileTest.php) |
| **Un solo modo di fare ogni cosa** | Le action fanno solo `Create`, `Update` o `Delete`; i controller sono CRUD o invokable; autorizzazione e validazione stanno solo nelle form request, che rifiutano i campi sconosciuti; niente policy né gate | [`tests/Unit/ArchTest.php`](tests/Unit/ArchTest.php) |
| **Si parte da ciò che serve** | Le feature opzionali vivono in `app/Features` e si eliminano, codice e pacchetti, con un solo comando | Il job `features` della CI elimina ogni feature a turno e rilancia tutti i controlli |
| **Una CI che può solo leggere** | Permessi in sola lettura, nessun segreto, action fissate a uno SHA di commit, nessun trigger privilegiato | [`.github/workflows/tests.yml`](.github/workflows/tests.yml), [`.ai/guidelines/github.blade.php`](.ai/guidelines/github.blade.php) |
| **AI-first** | Scritto da agenti AI, tenuti a regole committate nel repository e verificate dalla build | [`.ai/guidelines`](.ai/guidelines), [`.ai/rules`](.ai/rules), vedi [AI-first](#ai-first) |

## Requisiti

- PHP 8.4+
- Composer

## Installazione

```bash
git clone https://github.com/gorec96/laravel-api-kit.git my-api
cd my-api
composer setup
composer dev
```

`composer setup` installa le dipendenze, crea `.env`, genera la chiave dell'app, chiede quali [feature](#feature) tenere, esegue le migration sul database SQLite e lancia `php artisan boost:install` per configurare i tuoi agenti AI. `composer dev` avvia insieme il server, il worker della coda e il tail dei log.

L'API risponde su `http://localhost:8000/api/v1`.

## Cosa contiene

| Aspetto | Scelta |
| --- | --- |
| Framework | Laravel 13 |
| Autenticazione | Personal access token di Laravel Sanctum |
| Risposte | JSON:API resource ufficiali (`JsonApiResource`) |
| Strumenti AI | Laravel Boost e i plugin di Claude Code per gli agenti che scrivono il codice; Laravel MCP e l'AI SDK come feature opzionali |
| Feature | Cartelle opzionali e autonome in `app/Features`, scelte all'avvio del progetto |
| Test | Pest |
| Stile del codice | Laravel Pint, preset rigoroso (`strict_types`, classi `final`, confronti stretti) |
| Analisi statica | Larastan, livello max + phpstan-strict-rules |
| Refactoring | Rector (dichiarazioni di tipo, codice morto, qualità del codice) |
| Type coverage | Type coverage di Pest, 100% obbligatorio |
| Documentazione API | Scramble (OpenAPI 3.1) |
| CI | GitHub Actions su PHP 8.4, 8.5 e 8.6 |

## Feature

Tutto ciò che va oltre il core (registrazione, login, profilo, token) è una feature: una cartella autonoma in `app/Features`, con le sue rotte, migration, test e pacchetti Composer. Un nuovo progetto tiene quelle che gli servono ed elimina le altre:

```bash
php artisan features:select
```

Lo lancia `composer setup` per te. Dopo una conferma, una feature non scelta viene eliminata per sempre: la sua cartella, i suoi test in `tests/Feature/Features`, ogni riga marcata `// feature:{Name}` nel resto del codice e i suoi pacchetti Composer. Senza un terminale, come in CI, non viene chiesto nulla e si tiene tutto. Una volta fatta la scelta, togli il comando dallo script `setup` in `composer.json`.

Per saltare le domande, indica cosa eliminare: `php artisan features:select --delete=Roles --delete=Ai`. Una feature richiesta da un'altra si può eliminare solo insieme a quella.

| Feature | Cosa aggiunge |
| --- | --- |
| `Ai` | Il [Laravel AI SDK](https://laravel.com/docs/ai-sdk), configurato, con le tabelle per le conversazioni degli agenti |
| `Avatars` | [Immagini del profilo](#avatars), ricodificate senza metadati e servite solo al proprietario |
| `Mcp` | Un [server MCP](#server-mcp) su `/mcp`, così gli agenti AI usano l'API con i token dell'utente |
| `Roles` | Ruoli e permessi, basati su [spatie/laravel-permission](https://spatie.be/docs/laravel-permission), con gli endpoint per gestirli |

### Aggiungere una feature

1. Crea `app/Features/{Name}`, strutturata come `app/` (`Actions`, `Http/Controllers`, `Http/Requests`, `Models`, `Factories`, ...). Il suo `routes.php`, la cartella `migrations` e le traduzioni JSON nella cartella `lang` vengono caricati in automatico, le rotte sotto `/api/v1`.
2. Descrivila in `app/Features/{Name}/feature.json`:
   - `description`: cosa mostra `features:select`.
   - `packages`: i pacchetti Composer che servono solo a questa feature.
   - `files`: cosa tiene fuori dalla sua cartella, come `config/blog.php`.
   - `requires`: le altre feature senza cui non funziona.
3. Metti i suoi test in `tests/Feature/Features/{Name}`.
4. Dove deve agganciarsi a codice fuori dalla sua cartella (un trait su `User`, un case di un enum, un tool MCP, un comando schedulato), chiudi quella riga con `// feature:{Name}`, così la riga se ne va con la feature. In `.env.example` il marcatore è `# feature:{Name}`.
5. Il codice che gira all'avvio (comandi Artisan, listener di eventi, rate limiter) va nel service provider della feature, registrato in `bootstrap/providers.php` su una riga marcata.

Le convenzioni del core valgono per ogni feature, e i test di architettura le controllano in ogni cartella. In CI il job `features` elimina ogni feature a turno, poi tutte insieme, e ogni volta lancia `composer test`: una feature che non se ne va in modo pulito fallisce lì.

Gli agenti AI ricevono questi passi come skill [`creating-features`](.ai/skills/creating-features/SKILL.md), che `composer setup` installa per loro: chiedi al tuo agente di creare una feature e seguirà la procedura, dal manifest fino alla build verde.

### Roles

| Metodo | URI | Descrizione |
| --- | --- | --- |
| `GET` | `/roles` | Elenca i ruoli con i loro permessi, paginati |
| `POST` | `/roles` | Crea un ruolo (`name`, `permissions`) |
| `PATCH` | `/roles/{role}` | Rinomina un ruolo e ne sostituisce i permessi |
| `DELETE` | `/roles/{role}` | Elimina un ruolo, togliendolo ai suoi utenti |
| `GET` | `/users/{user}/roles` | Elenca i ruoli di un utente |
| `PUT` | `/users/{user}/roles` | Sostituisce i ruoli di un utente (`roles`, per nome) |

Ogni endpoint richiede un token completo e il permesso `roles:manage`, tranne che un utente può sempre elencare i propri ruoli. Senza il permesso, i ruoli di un altro utente rispondono `404`, come un account che non esiste, e lo stesso vale per modificare o eliminare un ruolo, come un ruolo che non esiste.

I permessi sono definiti nel codice, come case di `App\Features\Roles\Enums\Permission`. Aggiungi lì i tuoi e controllali nella form request dell'endpoint: `$user->checkPermissionTo(Permission::ManageRoles)`.

`php artisan db:seed` dà al primo utente un ruolo `admin` con tutti i permessi. Popola il database solo nell'ambiente `local` e altrove non fa nulla, anche con `--force`: lì crea il primo admin da `php artisan tinker`:

```php
$admin = resolve(CreateRole::class)->handle('admin', Permission::cases());
User::firstWhere('email', 'you@example.com')->assignRole($admin);
```

### Server MCP

Con la feature `Mcp` la tua applicazione è essa stessa un server MCP. `routes/ai.php` espone `App\Features\Mcp\Mcp\Servers\AppServer` su `/mcp`, protetto dagli stessi token Sanctum del resto dell'API, così un agente agisce sempre per conto di un utente reale e non può mai vedere più di quanto vede quell'utente. Gli utenti che non hanno verificato l'email ricevono lì un `403` in JSON, con lo stesso messaggio di quando creano un token.

```bash
php artisan make:mcp-tool ListOrdersTool
php artisan mcp:inspector mcp
```

`make:mcp-tool` scrive in `app/Mcp/Tools`: sposta il tool in `app/Features/Mcp/Mcp/Tools` e registralo in `AppServer`. Un tool che appartiene a un'altra feature vive nella cartella `Mcp/Tools` di quella feature, è registrato su una riga marcata `// feature:{Name}`, e la feature elenca `Mcp` in `requires`. Il `CurrentUserTool` incluso è un piccolo esempio, testato, da cui copiare.

### AI SDK

La feature `Ai` installa e configura il [Laravel AI SDK](https://laravel.com/docs/ai-sdk) (`config/ai.php`), così creare agenti, embedding o output strutturato è a un `php artisan make:agent` di distanza. Aggiungi la chiave di un provider in `.env` per iniziare.

### Avatars

| Metodo | URI | Descrizione |
| --- | --- | --- |
| `GET` | `/user/avatar` | Scarica l'avatar, un'immagine WebP quadrata |
| `POST` | `/user/avatar` | Carica un'immagine JPEG, PNG o WebP come `avatar`, in multipart form data |
| `DELETE` | `/user/avatar` | Elimina l'avatar |

Per scaricarlo serve `profile:read`, per cambiarlo un token completo. La feature è il riferimento per gli upload, gestiti come chiede [`.ai/guidelines/data.blade.php`](.ai/guidelines/data.blade.php): l'immagine viene ricodificata con GD (raddrizzata, ritagliata in un quadrato di al massimo 512 pixel, salvata in WebP), così i byte originali, i metadati EXIF e il nome del file non arrivano mai allo storage. Viene salvata con un nome casuale sul disco privato `local`, qualunque sia il disco di default, e solo il proprietario può scaricarla. Peso (5 MB) e dimensioni (4096 pixel) sono controllati prima ancora di decodificarla. Eliminare l'account elimina l'immagine e il suo file.

Il disco `local` non serve file da URL `/storage` (`serve` è spento in `config/filesystems.php`), quindi l'unico modo per arrivare a un file è un endpoint che controlla chi lo chiede. La feature richiede l'estensione `gd` di PHP con il supporto WebP, ed `exif` per raddrizzare le foto.

## Endpoint

Tutti gli endpoint hanno il prefisso `/api/v1`.

| Metodo | URI | Auth | Descrizione |
| --- | --- | --- | --- |
| `POST` | `/register` | | Crea un account e ricevi un token |
| `POST` | `/login` | | Scambia le credenziali con un token |
| `POST` | `/forgot-password` | | Invia per email un link per reimpostare la password |
| `POST` | `/reset-password` | | Reimposta la password, revocando tutti i token |
| `GET` | `/email/verify/{id}/{hash}` | URL firmato | Verifica l'indirizzo email |
| `POST` | `/email/verification-notification` | Token completo | Invia di nuovo l'email di verifica |
| `DELETE` | `/logout` | Token | Revoca il token corrente |
| `GET` | `/user` | `profile:read` | Mostra l'utente autenticato |
| `PATCH` | `/user` | Token completo | Aggiorna nome e lingua, e chiede di cambiare l'email |
| `DELETE` | `/user` | Token completo | Elimina l'account (richiede `password`) |
| `PUT` | `/user/password` | Token completo | Cambia la password, disconnettendo gli altri dispositivi |
| `GET` | `/user/tokens` | Token completo | Elenca i token dell'utente, paginati |
| `POST` | `/user/tokens` | Token completo, email verificata | Crea un token limitato ad alcune ability |
| `DELETE` | `/user/tokens/{token}` | Token completo | Revoca un token |
| `POST` | `/user/two-factor` | Token completo, email verificata | Inizia a configurare l'autenticazione a due fattori (richiede `password`) |
| `POST` | `/user/two-factor/confirmation` | Token completo, email verificata | La attiva con un `code` dall'app, e restituisce i codici di recupero |
| `POST` | `/user/two-factor/recovery-codes` | Token completo | Sostituisce i codici di recupero (richiede `password`, e `code` o `recovery_code`) |
| `DELETE` | `/user/two-factor` | Token completo | La disattiva (richiede `password`, e `code` o `recovery_code`) |

In più `GET /up` per gli health check, e `/mcp` per gli agenti AI con la feature `Mcp`.

### Autenticazione

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email": "taylor@laravel.com", "password": "password", "device_name": "iPhone"}'

# {"token": "1|aY7HZqcozhn1vjj7lNpS..."}

curl http://localhost:8000/api/v1/user -H "Authorization: Bearer 1|aY7HZqcozhn1vjj7lNpS..."
```

Ogni client riceve il suo token con un nome (`device_name`), così un utente vede dove ha fatto l'accesso e può revocare un singolo dispositivo. I token scadono dopo 30 giorni per default (`SANCTUM_EXPIRATION`, in minuti) e quelli scaduti vengono eliminati ogni giorno dallo scheduler.

### Ability dei token

I token di `/register` e `/login` sono token completi: hanno tutte le [ability](https://laravel.com/docs/sanctum#token-abilities). Per un agente o un'integrazione, crea un token limitato a ciò che gli serve:

```bash
curl -X POST http://localhost:8000/api/v1/user/tokens \
  -H "Authorization: Bearer <full token>" -H "Content-Type: application/json" \
  -d '{"name": "Claude", "abilities": ["profile:read"]}'
```

Le ability che un token può ricevere sono i case di `App\Enums\TokenAbility`. Aggiungi lì le tue e proteggi le rotte con i middleware `abilities` e `ability` di Sanctum, oppure controlla `$user->tokenCan()` nelle form request. Gestire l'account e i suoi token richiede sempre un token completo, così un token limitato non può mai darsi più permessi. Con la feature `Mcp`, i tool MCP seguono la stessa regola tramite `shouldRegister`: un agente vede solo i tool che il suo token consente.

### Autenticazione a due fattori

Gli utenti possono proteggere l'account con un codice da un'app di autenticazione (TOTP, RFC 6238), calcolato con [`pragmarx/google2fa`](https://github.com/antonioribeiro/google2fa):

1. `POST /user/two-factor` con la `password` restituisce un `secret` e un `otpauth_url`, che il frontend mostra come QR code. Il segreto resta in attesa, cifrato in cache, per 15 minuti.
2. `POST /user/two-factor/confirmation` con un `code` dall'app la attiva, revoca tutti gli altri token e restituisce 8 codici di recupero. Vengono mostrati solo qui e salvati solo come hash.
3. Da quel momento `/login` richiede anche un `code`, oppure un `recovery_code`, che funziona una volta sola. Senza, risponde `422` su `code`, e solo dopo che la password è giusta, così una password sbagliata risponde allo stesso modo in entrambi i casi. Per un orologio un po' sfasato si accettano i codici di un intervallo prima o dopo, ogni codice funziona una volta sola, e i codici sbagliati sono limitati a 5 al minuto per account, da tutti gli indirizzi insieme.

Per disattivarla e per sostituire i codici di recupero servono la `password` e un `code` o un `recovery_code`, così una password e un token rubati non bastano. Il segreto è l'unico salvato in modo da poterlo rileggere, perché i codici si calcolano da lì: usa il cast `encrypted`, è nascosto e viene cancellato quando si disattiva l'autenticazione a due fattori o si elimina l'account. Un utente che ha perso sia l'app sia i codici di recupero si può sbloccare da `php artisan tinker`, dopo aver verificato chi è:

```php
resolve(DeleteTwoFactorAuthentication::class)->handle(User::firstWhere('email', 'you@example.com'));
```

### Retry idempotenti

Un client che dopo un timeout ripete una richiesta che modifica qualcosa, con qualsiasi metodo tranne `GET`, `HEAD` e `OPTIONS`, può inviare un header `Idempotency-Key`, una stringa qualsiasi fino a 255 caratteri (va bene un UUID). La prima richiesta con una chiave viene eseguita; un retry con la stessa chiave e lo stesso body riceve la risposta salvata, con l'header `Idempotent-Replayed: true` esposto tramite CORS, invece di creare un secondo upload o inviare una seconda email. Anche una `PUT` o una `DELETE` che lasciano lo stesso stato risponderebbero in modo diverso la seconda volta: un cambio password ripetuto dopo il successo riceverebbe un `422` per la vecchia password attuale, un token già revocato un `404`.

- Le chiavi appartengono al token che le ha inviate: un altro token, anche dello stesso utente, non riceve mai la risposta.
- La stessa chiave con un body diverso risponde `422`, e un retry mentre la prima richiesta è ancora in corso risponde `409`.
- Una risposta che contiene un segreto (un nuovo token API, un segreto TOTP, i codici di recupero) è marcata `Cache-Control: no-store` e non viene mai tenuta: un retry risponde `409` con `Idempotent-Replayed: true`, senza creare di nuovo nulla. Un client che ha perso una risposta del genere elenca i suoi token o sostituisce i codici di recupero.
- Si tengono solo le risposte andate a buon fine, per 24 ore, cifrate con una chiave derivata dal token: una volta revocato, non si possono più leggere. Una richiesta fallita viene ripetuta davvero.
- Gli ospiti non hanno un token, quindi `/register`, `/login` e il reset della password vengono sempre eseguiti.

### Link nelle email

I link nelle email puntano al tuo frontend, che completa il flusso chiamando l'API:

- **Reset della password**: `{FRONTEND_URL}/reset-password?token=...&email=...`. Invia `token`, `email`, `password` e `password_confirmation` in POST a `/api/v1/reset-password`.
- **Verifica dell'email**: `{FRONTEND_URL}/verify-email?url=/api/v1/email/verify/...`. Fai una `GET` all'URL base della tua API seguito da `url`. Il path porta con sé firma e scadenza, quindi non serve un token e punta sempre e solo alla tua API.
- **Cambio dell'email**: `PATCH /user` con una nuova `email` mantiene quella attuale e, se nessun altro account usa il nuovo indirizzo, ci invia lo stesso link di verifica. Aprendolo, l'account passa al nuovo indirizzo, già verificato. La risposta è identica in entrambi i casi, quindi non rivela mai se esiste un altro account.

Le email sono inviate nella lingua dell'utente: passa `locale` (`en` o `it`) a `/register` o a `PATCH /user`. Senza, usano `APP_LOCALE`. Lo `User` implementa `HasLocalePreference` di Laravel, così anche le email in coda mantengono la lingua. Le lingue supportate sono i case di `App\Enums\Language`, con le traduzioni in `lang/{locale}.json`. Errori e messaggi dell'API restano in inglese.

Creare un token, attivare l'autenticazione a due fattori e usare il server MCP della feature `Mcp` richiedono un'email verificata: gli utenti non verificati ricevono un `403` in JSON con il messaggio `Your email address is not verified.`. Tutto il resto resta loro aperto, così chi ha scritto l'indirizzo sbagliato può correggerlo e verificare quello giusto: vedere e aggiornare il profilo, cambiare l'email e chiedere un nuovo link, cambiare la password, uscire, eliminare l'account, elencare e revocare i token, disattivare l'autenticazione a due fattori e sostituire i codici di recupero. Accesso e registrazione danno comunque loro un token. Aggiungi il middleware `verified` a ogni altra rotta che richiede un'email verificata.

Gli account che non verificano mai l'email vengono cancellati 7 giorni dopo la registrazione, con tutto ciò che contengono, esattamente come un account eliminato dal suo proprietario. Lo fa lo scheduler una volta al giorno, su un solo server, senza mandare email; fino ad allora l'account può chiedere un nuovo link e usare tutto ciò che non richiede un'email verificata. Cambia il periodo con `AUTH_UNVERIFIED_ACCOUNT_DAYS`, in giorni: qualunque valore che non sia un numero intero positivo vale 7.

### Avvisi di sicurezza

Gli utenti ricevono un'email, nella loro lingua, ogni volta che qualcuno accede, crea un token API, cambia o reimposta la password, chiede di cambiare l'indirizzo email, attiva o disattiva l'autenticazione a due fattori, o sostituisce i codici di recupero. L'avviso di cambio email va all'indirizzo attuale, anche se nel frattempo il cambio è andato a buon fine, e parte sia che un altro account usi il nuovo indirizzo sia che no. Gli avvisi partono solo verso un indirizzo verificato, così nessuno può riempire la casella di un altro registrandola e accedendo di continuo. Cambiare o reimpostare la password, o attivare l'autenticazione a due fattori, annulla anche un cambio email in sospeso, così il consiglio delle email, reimpostare la password, ferma davvero un cambio avviato da qualcun altro. Le email dicono cosa è successo e come reagire, mai quale dispositivo o token, perché i loro nomi li sceglie il client. Gli eventi sono i case di `App\Enums\SecurityEvent`, inviati con la notifica `App\Notifications\SecurityAlert`.

### Risposte

I model vengono restituiti come documenti [JSON:API](https://jsonapi.org) con content type `application/vnd.api+json`, usando le JSON:API resource incluse in Laravel 13. Gli sparse fieldset funzionano subito, e `?include=` funziona appena una resource dichiara le sue `$relationships`:

```bash
curl "http://localhost:8000/api/v1/user?fields[users]=name,email" -H "Authorization: Bearer ..."
```

```json
{
    "data": {
        "id": "1",
        "type": "users",
        "attributes": {
            "name": "Taylor Otwell",
            "email": "taylor@laravel.com"
        }
    }
}
```

Le liste sono paginate con il paginator di Laravel (`?page=2`), che aggiunge `links` (`first`, `last`, `prev`, `next`) e `meta` (`current_page`, `per_page`, `total`, ...) accanto a `data`.

Gli errori usano il formato JSON di Laravel e sono sempre JSON, anche quando il client non manda l'header `Accept`: un `message`, più un oggetto `errors` con una chiave per campo negli errori di validazione `422`. Gli ospiti ricevono `401`, i token senza l'ability necessaria `403`, gli utenti non verificati sulle rotte che richiedono un'email verificata `403`, i client oltre il rate limit `429`.

Ogni risposta ha un header `Request-Id` (esposto ai browser tramite CORS). Lo stesso ID è allegato a ogni riga di log scritta durante la richiesta e ai job che mette in coda, tramite il [Context](https://laravel.com/docs/context) di Laravel, così un errore segnalato da un client si ritrova nei log.

## AI-first

AI-first significa che il kit è scritto e mantenuto da agenti AI, tenuti alle stesse regole di chi contribuisce a mano. Non significa che l'app debba usare l'AI: le parti che servono AI, il [server MCP](#server-mcp) e l'[AI SDK](#ai-sdk), sono feature opzionali.

### Regole per gli agenti

Le convenzioni vivono nel repository, così ogni agente legge le stesse e ogni modifica si può confrontare con esse:

- [`.ai/guidelines`](.ai/guidelines) contiene le convenzioni del kit: solo API, dati, action, feature, workflow GitHub. Laravel Boost le trasforma in [`AGENTS.md`](AGENTS.md) e, per le convenzioni che valgono solo per alcuni path, in `.ai/rules/boost`.
- [`.ai/rules`](.ai/rules) contiene le regole legate ai path, caricate solo quando un agente tocca i file corrispondenti, più le decisioni registrate strada facendo.
- I test di architettura e `composer test` trasformano le regole più importanti in controlli, così una regola dimenticata da un agente fa fallire la build.

### Laravel Boost

[Laravel Boost](https://laravel.com/docs/boost) dà al tuo agente le linee guida di Laravel, le skill e un server MCP che legge lo schema, i log e la documentazione di Laravel della versione installata. Claude Code è configurato in `boost.json`; aggiungi altri agenti (`codex`, `cursor`, `copilot`, ...) alla sua lista `agents` e lancia `php artisan boost:install` per configurarli.

- `AGENTS.md` è l'unico file di linee guida per tutti gli agenti, aggiornato da `boost:update` dopo ogni `composer update`. `CLAUDE.md` si limita a importarlo (`@AGENTS.md`), come impostato in `config/boost.php`.
- `.ai/guidelines/foundation.blade.php` sostituisce la linea guida base di Boost per togliere i consigli sul bundling del frontend, che per un'API non servono.
- Le convenzioni del kit vivono in `.ai/guidelines/api-kit.blade.php`, così gli agenti sanno che è un'app solo API, JSON:API, basata su token.
- Le linee guida per path sono attive (`config/boost.php`): le convenzioni che valgono solo per alcuni path, come rotte, codice HTTP o test, vivono in `.ai/rules/boost` e vengono caricate solo quando un agente tocca quei file. `.ai/rules/index.md` associa ogni glob al suo file di regole.
- Chiedi al tuo agente di "ricordare" una decisione e Boost la registra come regola di progetto in `.ai/rules`. Committala, così il tuo team e ogni agente la ereditano.
- Le skill e la configurazione MCP della singola macchina sono generate, non committate.

### Plugin di Claude Code

`.claude/settings.json` attiva i plugin ufficiali di Laravel da [laravel/agent-skills](https://github.com/laravel/agent-skills), così Claude Code li propone appena dai fiducia al progetto:

- **laravel**: l'agente `laravel-simplifier`, che rivede e semplifica le modifiche recenti alla maniera di Laravel.
- **laravel-lsp**: code intelligence che conosce Laravel (completamento, hover, diagnostica, vai alla definizione). Richiede il server installato una volta per macchina:

```bash
composer global require laravel/lsp
```

## Documentazione API

[Scramble](https://scramble.dedoc.co) genera un documento OpenAPI 3.1 direttamente da rotte, Form Request e resource, senza annotazioni da tenere allineate. L'autenticazione Bearer è documentata su ogni rotta `auth:sanctum`.

- `http://localhost:8000/docs/api` è la reference interattiva, costruita con Scalar: tema Laravel, tema chiaro/scuro e richieste "try it" inviate direttamente alla tua API, mai tramite un proxy di terze parti.
- `http://localhost:8000/docs/api.json` è il documento grezzo, pronto per i generatori di client e per Postman.
- `php artisan scramble:export` lo scrive in `api.json`.

La documentazione è raggiungibile solo nell'ambiente `local`. Per esporla altrove, definisci un gate `viewApiDocs`.

## Qualità

```bash
composer test        # Rector (dry-run), Pint, Larastan, type coverage and the test suite
composer refactor    # Apply Rector refactorings
composer lint        # Fix code style
composer test:types  # Static analysis
```

`laravel/pao` è installato, così quando un agente AI lancia questi comandi riceve un output compatto e leggibile da una macchina invece del rumore del terminale.

## Configurazione

| Variabile | Default | Scopo |
| --- | --- | --- |
| `FRONTEND_URL` | `http://localhost:3000` | Dove puntano i link di reset della password e di verifica dell'email |
| `SANCTUM_EXPIRATION` | `43200` | Durata dei token in minuti |
| `AUTH_UNVERIFIED_ACCOUNT_DAYS` | `7` | Giorni prima che un account che non ha mai verificato l'email venga cancellato |
| `QUEUE_CONNECTION` | `database` | Dove girano i job e le email in coda |

Le email di verifica e di reset della password passano dalla coda, così un server di posta lento o guasto non blocca mai una richiesta. Scegli il driver con `QUEUE_CONNECTION`, il codice resta lo stesso:

| Driver | Worker | Usalo quando |
| --- | --- | --- |
| `database` | `php artisan queue:work` | Default, nient'altro da avviare |
| `redis`, `sqs`, `beanstalkd` | `php artisan queue:work` | Hai già quel servizio (`sqs` richiede `aws/aws-sdk-php`) |
| `deferred` | Nessuno | Nessun worker: i job girano nello stesso processo dopo l'invio della risposta, e vanno persi se il processo muore |
| `sync` | Nessuno | Solo nei test: i job tornano a girare dentro la richiesta |

I rate limit sono definiti in `App\Providers\AppServiceProvider`: 60 richieste al minuto per l'API, 5 tentativi di login al minuto per email e IP, 5 tentativi al minuto per account con la password attuale (cambio password, eliminazione dell'account e gli endpoint della verifica in due passaggi che chiedono la password, cioè attivazione, disattivazione e nuovi codici di recupero, li condividono apposta, così chi prova a indovinare la password ha 5 tentativi in tutto, non 5 per endpoint, e li consumano solo i token completi), 6 al minuto per gli altri endpoint sensibili, ciascuno con il proprio contatore, per utente o per indirizzo IP per chi non ha fatto l'accesso. In produzione le password devono avere almeno 12 caratteri, maiuscole e minuscole, numeri e simboli, e non comparire in data breach noti.

## Note di design

### Cosa deve avere uno starter kit API

Queste sono le funzionalità risultate essenziali confrontando gli starter kit ufficiali di Laravel, la documentazione di Laravel e i kit API della community, e come questo kit copre ciascuna:

| Essenziale | Come è coperto |
| --- | --- |
| Autenticazione con token | Personal access token di Sanctum, uno per dispositivo |
| Registrazione e login | `RegisteredUserController`, `AccessTokenController` |
| Logout e revoca dei token | Token corrente, un singolo token qualsiasi, tutti i token al reset della password |
| Token con scope | Ability di Sanctum da `App\Enums\TokenAbility`, gestione dell'account solo con un token completo |
| Reset della password | Password broker del framework, link che puntano al tuo frontend |
| Verifica dell'email | Link firmati gestiti dal tuo frontend, nessun token richiesto, endpoint per il reinvio |
| Gestione del profilo | Visualizza, aggiorna (una nuova email vale solo dopo la conferma dal suo link), elimina |
| Errori JSON coerenti | `PrefersJsonResponses` più il rendering JSON delle eccezioni |
| Rate limiting | Limiter globale dell'API più limiti più stretti sugli endpoint di autenticazione |
| Validazione | Form Request e trait di regole condivise in `app/Concerns` |
| Trasformazione delle resource | JSON:API resource, sparse fieldset, include |
| Paginazione | Paginator di Laravel con `links` e `meta` |
| Email in background | Email di verifica e di reset tramite la coda, con qualsiasi driver |
| Versioning | `/api/v1` tramite `apiPrefix` |
| Default sicuri | Model strict, eager loading automatico, date immutabili, niente comandi distruttivi in produzione, password robuste, nessuna chiamata HTTP non prevista nei test |
| Lingue delle email | Inglese e italiano, scelte per utente tramite `HasLocalePreference` |
| Tracciamento delle richieste | Header `Request-Id`, lo stesso ID nei log e nei job in coda |
| Retry sicuri | Header `Idempotency-Key` su tutti i metodi tranne `GET`, `HEAD` e `OPTIONS`, con la risposta ripetuta solo al token che l'ha inviato |
| Avvisi di sicurezza | Email per accessi, nuovi token, cambi di password, di email e della 2FA |
| Autenticazione a due fattori | TOTP con il codice inviato a `/login`, codici di recupero salvati come hash |
| Health check | `/up` |
| Test | Feature test con Pest per ogni endpoint |
| Qualità del codice | Rector, Pint, Larastan e CI |
| Strumenti AI | Boost e regole di progetto per gli agenti; server MCP e AI SDK come feature opzionali |
| Feature opzionali | `app/Features`, tenute o eliminate con `features:select`: ruoli e permessi, immagini del profilo, AI SDK, server MCP |
| Documentazione API | Scramble, generata dal codice |

### Funzionalità di Laravel 13 usate

- JSON:API resource per ogni risposta che contiene un model.
- Attributi PHP per la configurazione: `#[Fillable]` e `#[Hidden]` sul model, l'iniezione con `#[CurrentUser]` e le annotazioni `#[IsReadOnly]` nel tool MCP.
- Il middleware `PrefersJsonResponses`, così i client non devono mandare `Accept: application/json`.
- `php artisan dev` tramite `composer dev`.

### Lasciato fuori di proposito

Ognuna di queste è una buona idea per alcune API e peso morto per altre, quindi sono lasciate a te:

- **OAuth 2.1 (Laravel Passport)**: serve per le app di terze parti e per i client MCP che parlano solo OAuth. Il flusso di autorizzazione richiede un login nel browser e una pagina di consenso, quindi porta rotte web e view nell'app. Seguendo la [documentazione di Laravel MCP](https://laravel.com/docs/mcp#authentication), il kit resta su Sanctum finché non serve. Per aggiungerlo: installa [Passport](https://laravel.com/docs/passport#installation), pubblica la view di consenso con `php artisan vendor:publish --tag=mcp-views`, registrala con `Passport::authorizationView()`, aggiungi una pagina di login, poi chiama `Mcp::oauthRoutes()` e proteggi il server con `auth:api` in `routes/ai.php`.
- **Passkey**: il pacchetto ufficiale [`laravel/passkeys`](https://github.com/laravel/passkeys-server) gestisce WebAuthn, ma fa accedere gli utenti con una sessione. Un'API deve invece emettere un token Sanctum dopo aver verificato la passkey, e il relying party è il dominio del frontend.
- **Filtri e ordinamento**: [Spatie Query Builder](https://spatie.be/docs/laravel-query-builder) si abbina bene alle JSON:API resource.
- **Monitoraggio**: Laravel Nightwatch, Pulse o Telescope.
- **Login social**: Laravel Socialite.

## Licenza

Laravel API Kit è software open source rilasciato con [licenza MIT](LICENSE).
