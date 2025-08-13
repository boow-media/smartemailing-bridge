=== SmartEmailing Bridge ===
Contributors: boowmedia
Tags: smartemailing, email, forms, newsletter, integration
Requires at least: 6.2
Tested up to: 6.6
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Jednoduché a rychlé propojení WordPressu se SmartEmailingem (API v3). Ukládejte data z formulářů přímo do svých seznamů.

== Description ==
Plugin vytvoří REST endpoint `/wp-json/se-bridge/v1/contact`, který přijímá údaje z formulářů a odešle je do SmartEmailingu (POST /api/v3/contacts).

**Doporučené mapování polí (Webhook Field Map):**
- email → {E-mail}
- name → {Jméno}
- surname → {Příjmení}
- cellphone → {Telefon}
- listId → (ID seznamu)

== Installation ==
1. Nahrajte složku `smartemailing-bridge` do `/wp-content/plugins/`
2. Aktivujte plugin v **Pluginy**
3. V **Nastavení → SmartEmailing Bridge** vyplňte přihlašovací údaje a `X-SE-Token`

== Changelog ==
= 1.0.0 =
* První ostrá verze. Endpoint /contact, nastavení, log (50 záznamů), export CSV, nápověda.
