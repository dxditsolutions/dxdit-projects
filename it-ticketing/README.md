# IT Helpdesk - Aplicatie de ticketing IT

Aplicatie web pentru raportarea si gestionarea problemelor IT dintr-o organizatie.
Orice utilizator inregistrat poate crea tichete; tehnicienii si administratorii
pot gestiona toate tichetele (status, prioritate, asignare, raspunsuri).

Tehnologii: **PHP** (fara framework, PDO/MySQL) + **CSS** + **JavaScript** (tranzitii si actualizari AJAX), baza de date **MySQL** administrata prin **phpMyAdmin**.

## Roluri

- **user** - creeaza tichete si isi vede propriile tichete, comenteaza pe ele.
- **tehnician** - vede si gestioneaza toate tichetele (status, prioritate, asignare).
- **admin** - toate drepturile de tehnician + gestionare utilizatori si categorii.

Orice persoana isi poate crea singura cont din pagina de inregistrare (rol implicit `user`).
Un administrator poate promova ulterior un utilizator la rolul de tehnician sau admin din
panoul **Administrare > Utilizatori**.

## Instalare (XAMPP / WAMP / server LAMP)

1. Copiaza folderul `it-ticketing` in directorul web al serverului (ex: `htdocs/it-ticketing`).
2. Deschide **phpMyAdmin**, creeaza sau importa baza de date rulind fisierul
   [`sql/schema.sql`](sql/schema.sql) (tab **Import** sau **SQL**). Acesta creeaza automat
   baza de date `it_ticketing`, tabelele necesare, categoriile implicite si un cont admin.
3. Editeaza `config/config.php` si seteaza datele de conectare la baza de date
   (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) si `APP_URL` (calea catre aplicatie,
   ex: `http://localhost/it-ticketing`).
4. Acceseaza aplicatia in browser la `APP_URL`.

### Cont administrator implicit

```
Email:  admin@firma.ro
Parola: admin123
```

**Schimba parola imediat** dupa prima autentificare, din pagina **Profilul meu**.

## Structura proiectului

```
it-ticketing/
├── admin/              Panou administrare (utilizatori, categorii)
├── api/                Endpoint-uri AJAX (comentarii, status)
├── assets/css/         Stiluri + tranzitii
├── assets/js/          Interactiuni JS (toast-uri, AJAX, animatii)
├── config/             Configurare + conexiune PDO
├── includes/           Autentificare, functii helper, layout (header/footer)
├── sql/schema.sql      Schema baza de date pentru phpMyAdmin
├── uploads/            Fisiere atasate la tichete
├── dashboard.php       Lista tichete (filtrata dupa rol)
├── ticket_create.php   Formular tichet nou
├── ticket_view.php     Detaliu tichet + comentarii + gestionare
├── profile.php         Profilul utilizatorului
├── login.php / register.php / logout.php
└── index.php           Redirect catre dashboard/login
```

## Functionalitati

- Autentificare si inregistrare cu parole hash-uite (`password_hash`/`password_verify`).
- Protectie CSRF pe toate formularele.
- Creare tichete cu categorie, prioritate si atasament optional.
- Comentarii/discutii pe tichet, cu adaugare instant prin AJAX.
- Schimbare rapida a statusului unui tichet prin AJAX (fara reload).
- Filtrare si cautare tichete dupa status, prioritate si text.
- Panou administrare utilizatori (schimbare rol, activare/dezactivare cont) si categorii.
- Interfata responsive, cu tranzitii CSS/JS (fade-in, toast-uri, hover, animatii badge-uri).
