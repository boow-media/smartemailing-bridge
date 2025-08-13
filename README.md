# SmartEmailing Bridge

Jednoduché a rychlé propojení WordPressu se SmartEmailingem (API v3).  
Ukládá data z formulářů (email, name, surname, cellphone, listId) přímo do seznamů ve SmartEmailingu.

## Instalace
1) Nahrajte složku `smartemailing-bridge` do `wp-content/plugins/`
2) Aktivujte plugin ve WordPressu
3) Vyplňte přihlašovací údaje v **Nastavení → SmartEmailing Bridge**
4) Webhook v builderu formuláře nastavte na:
   - URL: `/wp-json/se-bridge/v1/contact`
   - Hlavička: `X-SE-Token: <váš token>`
   - Field map: `email`, `name`, `surname`, `cellphone`, `listId`

## Licenční ujednání
Viz soubor LICENSE.
