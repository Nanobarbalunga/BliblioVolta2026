# Account bibliotecario

Il bibliotecario è un utente della tabella `users` e accede da `/login`.

## Configurazione

Imposta queste variabili nel file `.env` prima di eseguire le migrazioni. Ciascuna variabile assente usa il proprio valore predefinito.

| Variabile | Valore predefinito |
| --- | --- |
| `APP_USER` | `root` |
| `APP_EMAIL` | `root@example.it` |
| `APP_PASSWORD` | `password` |

I valori predefiniti sono per lo sviluppo locale. Prima di pubblicare l'app, imposta credenziali dedicate e una password robusta. Laravel salva la password come hash. Se la configurazione è in cache, esegui `sail artisan config:clear` dopo aver cambiato il file `.env`.

## Inizializzazione

```bash
sail artisan migrate
sail artisan biblio-user:init
```

La migrazione iniziale e il comando usano la stessa procedura. L'account viene creato se l'email configurata è assente in `users`. Se l'email esiste, la procedura lascia i dati dell'utente come sono. Il rollback della migrazione conserva l'account, che potrebbe essere stato creato prima della migrazione o aggiornato in seguito.

## Reset

```bash
sail artisan bliblio-user:reset
sail artisan bliblio-user:reset --hard
```

Entrambi i comandi cercano prima l'email configurata e poi `root@example.it`. Puoi usare anche l'alias `biblio-user:reset`.

- Il reset normale aggiorna nome, email e password dell'utente trovato, conservandone l'identificativo. Se entrambe le ricerche falliscono, termina con errore.
- Con `--hard`, il comando elimina l'utente trovato e riesegue la procedura di inizializzazione nella stessa transazione. L'account ricreato riceve un nuovo identificativo. Se nessuna delle due email esiste, crea direttamente l'account configurato.

Per esempio, se l'account iniziale è `root@example.it` e imposti `APP_EMAIL=bibliotecario@example.it`, il reset normale cerca il nuovo indirizzo e poi quello predefinito. Se trova solo quello predefinito, aggiorna quell'account con il nuovo indirizzo. L'identificazione usa solo questi due indirizzi e non tiene uno storico delle email personalizzate precedenti.
