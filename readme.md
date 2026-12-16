# BiblioVolta

## Avvio locale

Con le dipendenze installate e il file `.env` configurato per MySQL di Sail:

```bash
sail up -d
sail artisan migrate
sail artisan db:seed --class=BookSeeder
sail artisan db:seed --class=StudentSeeder
```

La migrazione inizializza il bibliotecario. I seeder aggiungono libri e studenti di prova. Per avviare Vite, esegui `sail npm run dev` in un secondo terminale.

## Accesso

- [Home](http://localhost:8080/)
- [Login](http://localhost:8080/login)
- [Catalogo libri](http://localhost:8080/libri) dopo il login
- [Studenti](http://localhost:8080/studenti) dopo il login
- [Prestiti](http://localhost:8080/prestiti) dopo il login
- [Restituzioni](http://localhost:8080/restituzioni) dopo il login
- [Statistiche](http://localhost:8080/statistiche) dopo il login

Dalla pagina Prestiti, **Esporta CSV** scarica tutti i risultati dei filtri attivi.

## Approfondimenti

[Comandi personalizzati per il bibliotecario](app/Console/Commands/readme.md)
