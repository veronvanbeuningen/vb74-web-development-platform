# Cloudflare Turnstile – contactformulier

De publieke contactpagina ondersteunt Cloudflare Turnstile. De bestaande CSRF-controle, honeypot en server-side veldvalidatie blijven actief.

## Sleutels instellen

1. Open het Cloudflare-dashboard en ga naar **Turnstile**.
2. Maak een widget aan voor de domeinen waarop het formulier draait (bijvoorbeeld `test.vb74.nl` en `www.eendrachtafferden.nl`).
3. Kies bij voorkeur de widgetmodus **Managed**.
4. Stel in de afgeschermde configuratie van de betreffende omgeving deze twee waarden in:
   - `CLOUDFLARE_TURNSTILE_SITE_KEY`: de publieke Site Key.
   - `CLOUDFLARE_TURNSTILE_SECRET_KEY`: de geheime Secret Key.
5. Herhaal dit voor TEST en PRODUCTIE met de bijbehorende domeinen/sleutels.

De configuratie wordt geladen uit `site/config/test.php` of `site/config/productie.php`, of via environment variables. Voeg de sleutels toe aan de bestaande PHP-configuratie-array; commit de Secret Key nooit naar Git.

Voorbeeld (waarden vervangen door de sleutels uit Cloudflare):

```php
return [
    // bestaande instellingen ...
    'CLOUDFLARE_TURNSTILE_SITE_KEY' => '0x4AAAA...',
    'CLOUDFLARE_TURNSTILE_SECRET_KEY' => '0x4AAAA...',
];
```

Zolang geen sleutels zijn ingesteld, blijft het formulier werken met de bestaande CSRF- en honeypotbescherming. Zodra één van de sleutels is ingesteld, wordt Turnstile geactiveerd en worden inzendingen geweigerd totdat beide sleutels geldig zijn ingesteld en de servercontrole slaagt. De PHP-installatie moet cURL beschikbaar hebben voor de verificatie bij Cloudflare.
