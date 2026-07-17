# Trovaprezzi Manager

Plugin per WordPress + WooCommerce che permette di scegliere quali prodotti includere nel feed Trovaprezzi, aggiungendo o rimuovendo automaticamente l'attributo locale **Trovaprezzi = Pubblicato**, senza toccare gli altri attributi del prodotto (quelli usati per i filtri).

## Cosa fa

- Mostra una tabella con tutti i prodotti pubblicati del negozio, con ricerca e filtro (Tutti / Nel feed / Non nel feed).
- Bottone "Aggiungi" su ogni riga: crea l'attributo locale `trovaprezzi` con valore `Pubblicato` (nascosto, non usato per variazioni) **mantenendo intatti tutti gli attributi già presenti**.
- Bottone "Rimuovi": elimina **solo** l'attributo `trovaprezzi`, lasciando tutto il resto del prodotto invariato.
- Selezione multipla + azioni in blocco (Aggiungi/Rimuovi selezionati).
- Paginazione lato server (50 prodotti per pagina) pensata per cataloghi grandi (10.000+ prodotti).
- **Scansione e riparazione automatica**: rileva prodotti in cui l'attributo è stato salvato come tassonomia globale `pa_trovaprezzi` (formato che Trovaprezzi NON legge) e li converte nel formato locale corretto `trovaprezzi` con un click.

## ⚠️ Il problema con `pa_trovaprezzi` (risolto in v1.1)

Trovaprezzi richiede l'attributo nel formato **locale** (personalizzato per prodotto): nome esatto `trovaprezzi`, valore `Pubblicato`. Se invece l'attributo viene creato come **attributo globale** di WooCommerce (cioè una tassonomia, visibile in **Prodotti → Attributi**), WooCommerce lo salva internamente come `pa_trovaprezzi` — e lo script del feed non lo riconosce, perché cerca `trovaprezzi`, non `pa_trovaprezzi`.

Questo può succedere se, prima di usare questo plugin, l'attributo "Trovaprezzi" è stato creato anche solo una volta da **Prodotti → Attributi** (che lo registra sempre come tassonomia globale), oppure se un plugin/import precedente lo ha generato così.

**Come lo risolve il plugin:**
1. Tutte le funzioni di aggiunta/lettura ora forzano sempre la creazione come attributo **locale** (`set_id(0)`, mai una tassonomia).
2. All'apertura della pagina, il plugin scansiona il database (query diretta sulla tassonomia `pa_trovaprezzi`) e mostra un banner di avviso se trova prodotti con il formato sbagliato.
3. Cliccando **"Ripara automaticamente"**, il plugin converte in blocco quei prodotti: rimuove l'attributo tassonomia `pa_trovaprezzi` e scrive l'attributo locale corretto `trovaprezzi = Pubblicato`, senza toccare nessun altro attributo del prodotto.

Dopo la riparazione, verifica nello script di Trovaprezzi che il feed legga correttamente i prodotti (potrebbe essere necessario rigenerare/svuotare la cache del feed lato loro).

## Installazione

1. Comprimi la cartella `trovaprezzi-manager` in un file `.zip` (deve contenere `trovaprezzi-manager.php` e la sottocartella `assets/`).
2. In WordPress vai su **Plugin → Aggiungi nuovo → Carica plugin** e seleziona lo zip.
3. Attiva il plugin.
4. Nel menu laterale di WordPress vedrai la voce **Trovaprezzi**.

Requisiti: WooCommerce attivo, utente con permesso `manage_woocommerce` (Amministratore o Shop Manager).

## Come funziona internamente

Il plugin usa l'API WooCommerce `WC_Product::get_attributes()` / `set_attributes()`:

- Quando aggiungi un prodotto al feed, il plugin legge l'array di attributi esistenti, **aggiunge una nuova voce** `WC_Product_Attribute` con nome `Trovaprezzi` e opzione `Pubblicato`, e salva. Gli attributi esistenti restano nell'array, quindi non vengono toccati.
- Quando rimuovi un prodotto dal feed, il plugin trova la chiave dell'attributo `Trovaprezzi` nell'array (`sanitize_title('Trovaprezzi')`) e la rimuove con `unset()`, lasciando il resto dell'array intatto.
- L'attributo è impostato come **non visibile** sulla pagina prodotto e **non usato per variazioni**, così non sporca la UI del frontend né influisce sui filtri esistenti — esattamente come richiesto da Trovaprezzi (attributo presente solo per il feed).

Questo corrisponde esattamente a quello che faresti manualmente da **Prodotti → modifica prodotto → Attributi → aggiungi attributo personalizzato "Trovaprezzi" con valore "Pubblicato"**, ma automatizzato e in massa.

## Note importanti

- **Backup prima del primo utilizzo di massa**: anche se la logica preserva gli attributi esistenti, è buona prassi fare un backup del database prima di lanciare un'operazione bulk su migliaia di prodotti.
- **Cache del feed**: dopo aver aggiunto/rimosso prodotti, verifica con lo script di Trovaprezzi che il feed si rigeneri (a seconda di come è configurato lo script, potrebbe usare una cache che si aggiorna a intervalli, oppure on-demand).
- **Compatibilità con HPOS**: il plugin usa solo le API standard di `WC_Product` (`wc_get_product`, `wc_get_products`, `get_attributes`, `set_attributes`, `save`), quindi è compatibile sia con il sistema di post classico sia con High-Performance Order Storage / nuove tabelle prodotto di WooCommerce.
- **Prestazioni su 10.000+ prodotti**: la lista è paginata lato server (`wc_get_products` con `limit`/`page`), quindi non carica mai tutto il catalogo in memoria in una volta. Il conteggio delle statistiche ("Nel feed") scorre le pagine in background via AJAX; su cataloghi molto grandi questo richiede qualche secondo ma non blocca l'interfaccia.
- **Filtro "Nel feed" / "Non nel feed"**: essendo un attributo locale (non una tassonomia globale `pa_trovaprezzi`), il filtro viene applicato lato PHP dopo il recupero della pagina di prodotti. Funziona correttamente ma se preferisci un filtro più efficiente su cataloghi enormi, si può convertire l'attributo in una tassonomia globale (`pa_trovaprezzi`) — fammi sapere se vuoi questa variante.

## Estensioni possibili (se ti servono in futuro)

- Esportazione/importazione CSV degli ID prodotto da includere nel feed.
- Regola automatica: includere/escludere prodotti in base a categoria, marca, presenza di stock, ecc.
- Log delle modifiche (chi ha aggiunto/rimosso cosa e quando).

# 7pScript Code
7pScript Code per la gestione del feed Trovaprezzi, che legge l'attributo locale `trovaprezzi = Pubblicato` e genera il feed XML. Non incluso in questo plugin, ma disponibile separatamente su richiesta, questi file devono essere nella cartella main del tuo sito WordPress. 
Sui file pdf ci sono le indicazione per l'installazione e la configurazione dello script.


## Update Versions 
- Versione 1.0 (2026-03-15) Prima release stabile.
- Versione 1.1 (2026-04-10) Fixing bug: gestione corretta dell'attributo locale `trovaprezzi` e conversione automatica da tassonomia globale `pa_trovaprezzi`. Aggiunta scansione e riparazione automatica.
- Versione 1.2 (2026-05-05) Migliorata la gestione della paginazione e del filtro "Nel feed" / "Non nel feed" per cataloghi molto grandi. Aggiunta opzione di esportazione CSV degli ID prodotto.
- Versione 1.3 (2026-06-01) Aggiunta compatibilità con WooCommerce HPOS e ottimizzazione delle query per cataloghi > 10.000 prodotti.