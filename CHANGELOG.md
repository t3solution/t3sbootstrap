# Changelog

Alle nennenswerten Änderungen an `EXT:t3sbootstrap`.

---

## 5.3.63 — Unterer Zusatzbereich war seit 5.3.62 leer

Betrifft die folgenden Dateien:

```
CHANGELOG.md
Classes/Backend/EventListener/PageInfo.php
Classes/DataProcessing/ConfigProcessor.php
composer.json
ext_emconf.php
releaseNote.pdf
```

### Behoben — `expandedcontentEnablebottom`

Der untere Zusatzbereich (colPos 21) wurde im Frontend nicht mehr ausgegeben,
und das Log meldete bei jedem Seitenaufruf:

```
Undefined array key "expandedcontentEnablebottom" in ConfigProcessor.php
```

Die Spalte `expandedcontent_enablebottom` gibt es in `ext_tables.sql` und im
Model, im TCA aber seit 5.3.40 nicht mehr — dort steht ein einziger Schalter
`expandedcontent_enabletop`, dessen Label „Top & Bottom" nennt. Der
`ConfigProcessor` las trotzdem einen eigenen Wert für unten.

Aufgefallen ist das erst jetzt, weil 5.3.62 die Konstanten aus den TCA-Spalten
erzeugt statt per Reflection aus den Model-Properties. Vorher stand in der
Konfiguration die unaufgelöste Zeichenkette `{$bootstrap.config.…}` — die ist
nicht leer, also galt der Bereich als eingeschaltet. Mit dem Wegfall der Zeile
wurde daraus `false`, `hasContent` wurde für unten nie berechnet, und das
Partial fand nichts zum Anzeigen.

Beide Bereiche folgen jetzt dem einen Schalter, wie es das Label sagt.

Gemeldet von Carsten Hager und in
[#545](https://github.com/t3solution/t3sbootstrap/issues/545) von max951.

### Behoben — leerer Zusatzbereich auf übersetzten Seiten

`hasContent()` fragte nur nach `pid` und `colPos`. Der
`FrontendRestrictionContainer` deckt `hidden`, `starttime` und `fe_group` ab,
die Sprache aber nicht. Auf einer übersetzten Seite meldete die Prüfung deshalb
auch dann Inhalt, wenn in dieser Sprache nichts in colPos 20 oder 21 lag — der
Bereich wurde leer ausgegeben, samt Wrapper, Container und seit 5.3.62 samt
Landmark mit `aria-label`.

Ein schlichter Sprachfilter wäre falsch gewesen: Im Overlay-Modus tragen die
Inhaltszeilen `sys_language_uid = 0`, danach zu filtern hätte dort *jeden*
Bereich ausgeblendet. Gefragt wird deshalb nach allen Sprach-IDs, die das
Frontend überhaupt heranziehen kann: die angeforderte Sprache, die Sprache, in
der die Datensätze geholt werden, die gesamte Fallback-Kette der Site, die
Standardsprache und `-1` für „Alle Sprachen“. Die Liste kommt aus dem
`LanguageAspect`, also aus derselben Quelle, aus der sich auch das Frontend
bedient.

Enger zu filtern wäre gefährlich: Bei einer Fallback-Kette über mehrere
Sprachen gibt das Frontend Datensätze einer dritten Sprache aus. Hätte die
Prüfung die nicht gekannt, wäre ein Bereich mit Inhalt verschwunden — schlimmer
als der leere Rahmen, der hier behoben wird.

### Entfernt — tote Abfrage in der Seiten-Info

`PageInfo` prüfte `expandedcontent_enablebottom` mit. Das Feld steht seit 5.3.40
nicht mehr im TCA, die Spalte bleibt also immer 0 — die Bedingung konnte nie
wahr werden. Sie und die unnötige Spalte im `SELECT` sind entfallen.

Die Spalte selbst bleibt vorerst in `ext_tables.sql` und im Model stehen: Sie zu
entfernen würde bei jedem Anwender einen Spalten-Löschvorschlag im
Datenbankvergleich auslösen, und dafür ist in einem Bugfix-Release kein Platz.

---

## 5.3.62 — KI-Kennzeichnung, Sprunglinks, fremdes SCSS auf Wunsch

Betrifft die folgenden Dateien:

```
CHANGELOG.md
ext_conf_template.txt
Classes/Backend/Hooks/OutsourcedFiles.php
Classes/Components/Button.php
Classes/Controller/ConfigController.php
Classes/DataProcessing/ConfigProcessor.php
Classes/Hooks/PageRenderer/PreProcessHook.php
Classes/Service/CompileService.php
Configuration/Sets/T3sbootstrap/setup.typoscript
Classes/ViewHelpers/AiLabelViewHelper.php
Resources/Public/Icons/AiLabel/ (12 SVG)
Configuration/Sets/T3sbootstrap/constants.typoscript
Configuration/Sets/T3sbootstrapContentBlocks/setup.typoscript
Configuration/Sets/T3sbootstrapImage/settings.definitions.yaml
Configuration/TCA/Overrides/sys_file_metadata.php
Configuration/TCA/Overrides/sys_file_reference.php
Configuration/TypoScript/Lib/ContentElement.typoscript
ext_localconf.php
ext_tables.sql
Resources/Private/Backend/ContainerPreview/.../swiper_container/Preview.fluid.html
Resources/Private/Language/de.locallang.xlf
Resources/Private/Language/locallang.xlf
Resources/Private/Partials/BackendLayouts/*.fluid.html
Resources/Private/Partials/Content/Swiper/Default.fluid.html
Resources/Private/Partials/Page/ExpandedContent/Bottom.fluid.html
Resources/Private/Partials/Page/ExpandedContent/Top.fluid.html
Resources/Private/Partials/Page/Footer.fluid.html
Resources/Private/Partials/Page/Skiplinks.fluid.html
Resources/Private/Templates/Content/ImageGallery.fluid.html
```

### Behoben — Seitentitel im oberen Zusatzbereich verschwand

Steht *Seitentitel (h1)* auf *im oberen Zusatzbereich* und ist dieser Bereich auf
einer Seite leer, wurde `ExpandedContent/Top` gar nicht erst ausgegeben — und mit
ihm der Seitentitel. Die Seite stand ohne h1 da, weil ein Inhaltselement fehlte.
Die Bedingung lässt den Bereich jetzt auch dann zu, wenn der Titel dort wohnt.
Besteht seit 5.3.40.

### Entfernt — `fontawesomeCss`

`ext_localconf.php` fragte die Extension-Konfiguration nach einem Schlüssel, den
`ext_conf_template.txt` nie definiert hat; die Konstante wurde nirgends gelesen.

### Neu — Kennzeichnung von KI-Bildern

Bilder, an denen KI beteiligt war, lassen sich mit dem Symbol kennzeichnen, das
die Europäische Kommission dafür veröffentlicht. Abgeschaltet, solange
`aiLabel` in der Extension-Konfiguration auf 0 steht — der Vorgabe.

**Wo der Wert steht.** An der Datei, im Dateilisten-Modul: wie ein Bild entstanden
ist, gehört zum Bild, nicht zu einer seiner Verwendungen. Wer es einmal
kennzeichnet, muss nicht an jede Einbindung denken. An der Verwendung steht
dasselbe Feld noch einmal, mit der Vorgabe *wie Datei* — für den Fall, dass eine
einzelne Stelle abweichen soll, bis hin zu *keine Kennzeichnung*.

Vier Werte: *keine*, *KI beteiligt*, *vollständig KI-generiert*, *teilweise
KI-modifiziert*. Die drei letzten entsprechen den drei Symbolen der Kommission.

Die Beschriftung der Symbole ist englisch und bleibt es — „AI GENERATED" und
„AI MODIFIED" sind als Pfade eingestanzt, und die Kommission veröffentlicht keine
andere Fassung. Mit `aiLabel = 2` steht der übersetzte Text daneben.

Die Symbole liegen als SVG bei, in je vier Farbvarianten. Nur das Grundsymbol
*KI beteiligt* ist ein rundes Abzeichen; die beiden anderen sind Pillen, in denen
*AI GENERATED* bzw. *AI MODIFIED* steht — auf Englisch, so gibt die Kommission
sie heraus.

**Warum dafür ein ViewHelper nötig ist.** `FileReference::getProperties()` mischt
Datei und Referenz und stellt anschließend jeden Referenzwert wieder her, der
nicht `null` ist — eine leere Zeichenkette eingeschlossen. Die Vorgabe *wie
Datei* hätte den Wert der Datei damit gelöscht statt geerbt. `AiLabelViewHelper`
liest die Referenz roh und fällt auf die Datei zurück; er kommt auch mit blanken
`File`-Objekten zurecht, wie sie aus Dateisammlungen und Ordnern stammen.

**Ausgabe.** Ein eigenes Partial `Content/Media/AiLabel`, eingebunden überall dort,
wo t3sbootstrap eine Abbildung rendert: Bild und Text-Medien, Galerie, Karussell,
Swiper, Cards samt FlipCard und ProfileCard, Hover-Effekte sowie Liste und
Einzelansicht der News. Der Copyright-Hinweis sitzt nur an sechs davon — bei einer
Kennzeichnung wäre eine Lücke mehr als ein Schönheitsfehler.

EXT:news löst Partials nur gegen seine eigenen Wurzelpfade auf, `Content/Media/AiLabel`
liegt außerhalb davon. Im news-Partialbaum liegt deshalb eine Kopie, und
`plugin.tx_news.settings` bekommt die drei Werte mit. Das Symbol sitzt standardmäßig oben
links in der Abbildung, der Copyright-Hinweis unten rechts — Ecke und Farbvariante
sind Site-Settings (`bootstrap.image.aiLabelPosition`, `…aiLabelColor`). Mit
`aiLabel = 2` steht der Text daneben. Für Hilfstechnik trägt das Symbol ein
`aria-label` mit demselben Text, in einfacher Sprache, wie von der Kommission
gewünscht.

**Was das nicht leistet.** Die Kommission verlangt, dass die Kennzeichnung auch
nach dem Herunterladen oder Weiterteilen sichtbar bleibt. Ein Symbol auf der
Seite überlebt kein Speichern des Bildes — das gehört ins Bild oder in die
Datei-Metadaten und ist Sache des Werkzeugs, das das Bild erzeugt hat. Und:
Welche Inhalte überhaupt gekennzeichnet werden müssen, entscheidet Artikel 50
Absatz 4 der KI-Verordnung, nicht diese Extension. Die Symbole sind freiwillig,
ihre Verwendung ist laut Kommission für sich genommen kein Nachweis von
Konformität.

Das Feld an den Metadaten trägt `l10n_mode => exclude`: wie ein Bild entstanden
ist, hängt nicht von der Sprache ab. Ohne das bliebe ein Bild, das erst nach der
Übersetzung seiner Metadaten gekennzeichnet wird, auf den übersetzten Seiten ohne
Label.

**Datenbankänderung:** je eine Spalte `tx_t3sbootstrap_ai_label` in
`sys_file_reference` und `sys_file_metadata`. Nach dem Update einmal den
Datenbankvergleich laufen lassen.

Angeregt von Carsten Hager.

### Neu — `additionalScssDirs`

Seit 5.3.60 kompiliert t3sbootstrap nur noch SCSS aus dem eigenen
Asset-Verzeichnis ([#537](https://github.com/t3solution/t3sbootstrap/issues/537)).
Das war die Behebung eines Fehlers, hat aber Installationen getroffen, die genau
darauf gebaut hatten: wer sein SCSS im Sitepackage liegen hatte und t3sbootstrap
kompilieren ließ, stand ohne Compiler da
([#541](https://github.com/t3solution/t3sbootstrap/issues/541)).

Die neue Extension-Konfiguration `additionalScssDirs` nimmt weitere
Verzeichnisse auf — komma-getrennt, `EXT:`-Pfade erlaubt:

```
additionalScssDirs = EXT:sitepackage/Resources/Public/Scss/, fileadmin/scss/
```

Leer gelassen bleibt es beim Verhalten von 5.3.60. `..` wird abgewiesen, nicht
vorhandene Verzeichnisse werden verworfen.

### Neu — Hinweis statt stiller Übergehung

Wird eine `.scss`-Datei nicht kompiliert, weil sie außerhalb der erlaubten
Verzeichnisse liegt, steht das jetzt im Log — einmal pro Datei und Request,
mit dem Verweis auf `additionalScssDirs`. Vorher verschwand die Datei
kommentarlos.

### Behoben — ein Fehler im SCSS nahm die ganze Seite mit

Der `catch`-Block des PageRenderer-Hooks verwarf die komplette Stylesheet-Liste,
also auch fertiges CSS, das mit dem Fehler nichts zu tun hatte. Betroffene
Seiten standen ohne jedes Stylesheet da. Verworfen wird jetzt nur noch eine
`.scss`-Referenz — die kann der Browser ohnehin nicht verwenden —, alles
andere bleibt stehen.

### Geändert — Seitentitel „im Hauptinhalt“ steht jetzt auch dort

Bei *Seitentitel (h1) → im Hauptinhalt* stand der Titel in den mehrspaltigen
Backend-Layouts über dem Grid — über die volle Breite, also auch über der
Sidebar. Gemeint war der Hauptinhalt, und beim einspaltigen Layout stand er von
jeher innerhalb von `<main class="main-content">`.

Jetzt in allen Layouts gleich: der Titel wird in `.main-content` gerendert. Der
eigene Container des Titels entfällt dabei, solange die Zeile einen hat — die
Spalte steht bereits darin; hat die Seite keinen Container, bleibt er.

Betrifft `TwoCol_3-9`, `TwoCol_9-3` und `ThreeCol`. Wer die Partials ausgelagert
hat, muss nachziehen.

### Behoben — Navbar-Breakpoint galt für alle Sites

Bei mehreren Rootseiten schrieb `OutsourcedFiles` in jeden
`[site("rootPageId") == …]`-Block dieselbe Breite — nämlich die des gerade
gespeicherten Datensatzes. Wer die Breite einer Site änderte, stellte damit alle
um; die zuletzt gespeicherte gewann.

Die Breite wird jetzt je Konfigurationsdatensatz ermittelt. Das `t3sbsetup.typoscript`
nennt sie außerdem nicht mehr als festen Wert, sondern als Konstante — wie jeden
anderen Schlüssel auch, denn ein fester Wert dort hätte den Unterschied wieder
eingeebnet.

### Behoben — drei Übersetzungen in der Swiper-Vorschau

Im Vorschau-Template des Swiper-Containers stand `locallang_be.flexform.…` statt
`locallang_be.xlf:flexform.…`. Der Schlüssel ließ sich nicht auflösen, und die
Vorschau zeigte statt *Navigation*, *Pagination* und *Autoplay* dreimal nur
`: true`. Vier Stellen waren betroffen, die vierte ist *Custom JS*.

### Behoben — fehlendes Komma im Swiper-JavaScript

In `Content/Swiper/Default.fluid.html` fehlte hinter `b10` ein Komma. Der Browser
liest die folgenden Zuweisungen dadurch nicht mehr als Teil der
`var`-Deklaration, sondern legt globale Variablen an — ohne Strict Mode ohne
Fehlermeldung.

### Entfernt — die Rasterkopie in `fileadmin/`

Das Backend-Modul kopierte beim Öffnen `raster.png` nach
`fileadmin/T3SB/Resources/Public/Images/` und legte das Verzeichnis dafür an. Die
Kopie liest längst niemand mehr: `BackgroundImageUtility` holt das Raster über
die System-Resource-API direkt aus der Extension. Die Kopie, die Konstante
`rasterPath` und die beiden Klassenkonstanten sind entfallen. Ein vorhandenes
`fileadmin/T3SB/` kann gelöscht werden, sofern dort nichts anderes liegt.

### Behoben — Funde aus einem Code-Review

Ein Anwender hat 5.3.62 durchsehen lassen. Was davon trug:

**Verschachtelte Links im Swiper.** Hatte ein Bild im Slide einen Link, stand
`<a class="card-imglink"><a class="ce-link">…</a></a>` im Markup — ungültiges
HTML, und im Zoom-Fall übernahm der innere Link, statt die Lightbox zu öffnen.
Die Section setzt den Link jetzt als einzige Stelle; im Zoom-Fall bekommt sie
`noLink` mit.

**Originalbild über einen festen Pfad.** `src="fileadmin/{file.identifier}"`
erzeugte einen doppelten Schrägstrich und fand Dateien außerhalb der
Standard-Ablage nie. Drei Stellen — Swiper, Karussell und `Media/Rendering/Image`
— nehmen jetzt die Originaldatei über FAL.

**SCSS-Fallback griff zu weit.** Steigt der Parser aus, weil eine andere
Extension scssphp 2.x mitbringt, lieferte `getCompiledFile()` für *jede* `.scss`
`bootstrap.min.css` zurück — auch für Dateien aus `additionalScssDirs`. Bootstrap
wäre doppelt geladen und das fremde SCSS verschwunden. Der Ersatz gilt jetzt nur
noch für Dateien unterhalb des eigenen Asset-Verzeichnisses.

**`disableOnInteraction` an der falschen Stelle.** Die Option stand auf oberster
Ebene, Swiper liest sie nur innerhalb von `autoplay`. Mit Swiper 12 folgenlos,
davor stoppte das Autoplay nach der ersten Bedienung.

**Unaufgelöste Platzhalter im erzeugten Setup.** `buildSetup()` schrieb eine
Zeile je Model-Property, `getConstants()` aber nur je TCA-Spalte — für
`jumbotronRounded`, `expandedcontentEnablebottom`, `updated` und `pid` blieb
`{$bootstrap.config.…}` als Text stehen. Beide Dateien kommen jetzt aus
derselben Quelle, die Reflection entfällt.

**Zeilenumbrüche im `class`-Attribut.** `f:variable` mit öffnendem und
schließendem Tag nimmt Umbruch und Tab in den Wert. In `OneCol` landete das im
`class` von `<main>`. Fünf Stellen auf die einzeilige Schreibweise umgestellt.

**Kleinkram.** Ein ungeprüfter Zugriff auf die Metadaten des SCSS-Caches
(`AbstractParser`), `is_array($params[$key])` ohne `??`, die ungenutzte Konstante
`MANAGED_ASSETS` samt abgebrochenem Kommentar, die tote Konstante
`bootstrap.extconf.customSectionOrder`, ein in `MediaViewHelper` erneut
registriertes `additionalAttributes`, und der Autoload-Namespace in
`ext_emconf.php` (`T3sbs` statt `T3SBS`).

Nicht übernommen wurde der Vorschlag, den Hinweis auf nicht kompiliertes SCSS auf
`debug` herunterzustufen: TYPO3 schreibt per Vorgabe ab `warning`, der Hinweis
wäre genau dort unsichtbar, wo er gebraucht wird.

### Geändert — Sprunglinks treffen jetzt den Hauptinhalt ([#542](https://github.com/t3solution/t3sbootstrap/issues/542))

Die Sprunglinks (`bootstrap.skiplinks`) kannten nur Navigation, Inhalt und
Fußzeile. Die optionalen Bereiche ober- und unterhalb des Inhalts waren nicht
erreichbar — gemeldet von einem Prüfwerkzeug für Barrierefreiheit.

Dabei kamen zwei ältere Schwächen mit heraus:

**Das Ziel war der Rahmen, nicht der Inhalt.** „Skip to main content" zeigte auf
`#page-content`, und dieser Wrapper umschließt das komplette Backend-Layout —
der Sprung landete *vor* dem optionalen Bereich, nicht dahinter. Das `<main>`
hatte gar keine `id`. Es hat jetzt `id="main-content"`, und der Link zielt
dorthin.

**Der Fokus blieb stehen.** Nur `#main-navbar` trug `tabindex="-1"`. Ohne das
scrollt der Browser zwar, lässt den Tastaturfokus aber auf dem Sprunglink —
genau der Befund, den Prüfwerkzeuge zu WCAG 2.4.1 melden. Alle Sprungziele
tragen es jetzt.

Die Liste folgt der Dokumentreihenfolge: Navigation, Inhalt oberhalb,
Hauptinhalt, Inhalt unterhalb, Fußzeile. Die beiden optionalen erscheinen nur,
wenn ihr Bereich eingeschaltet **und** befüllt ist.

Die Beschriftungen standen fest auf Englisch im Template. Sie liegen jetzt als
fünf Schlüssel `skiplink.*` in `locallang.xlf` und `de.locallang.xlf`.

Der Kontrast der Sprunglinks reichte nicht: die Linkfarbe des Themes auf
`aliceblue` ergab 4,2:1, verlangt sind 4,5:1 (WCAG 1.4.3) — bei einem dunklen
Theme war es schlechter. Vorder- und Hintergrundfarbe stehen jetzt beide fest,
mit 12,6:1 und unabhängig vom Theme.

Die Seitenleisten tragen jetzt einen Namen ([#543](https://github.com/t3solution/t3sbootstrap/issues/543)):
`aria-label` über `landmark.asideLeft` und `landmark.asideRight`. `<aside>` ist an
dieser Stelle ohnehin eine Landmark — ein `role="complementary"` wäre nur eine
Wiederholung —, aber im dreispaltigen Layout stehen zwei davon nebeneinander, und
ohne Namen sind sie in der Landmark-Navigation nicht auseinanderzuhalten.

Die beiden optionalen Bereiche sind außerdem Landmarks geworden: `role="region"`
mit einem übersetzten `aria-label` (`landmark.contentTop` / `landmark.contentBottom`).
Navigation, Hauptinhalt und Fußzeile sind es über `<nav>`, `<main>` und `<footer>`
längst — die beiden Bereiche waren die einzigen Sprungziele ohne. Werkzeuge zur
Landmark-Navigation finden sie jetzt.

Danke an @wini2 für den Bericht und den Entwurf.

### Behoben — Content Blocks mit Bild brachen ab

Mit dem optionalen Set `t3sbs/t3sbootstrap-content-blocks` warf ein Content
Block, dessen Feld `image` gefüllt war, eine PHP-Warnung — und wo Warnungen als
Exception behandelt werden, die ganze Seite:

```
Undefined array key "breakpoint" in BootstrapProcessor.php
```

Das Set hängte den `BootstrapProcessor` an `lib.contentBlock`, kopierte aber nur
die beiden `dataProcessing`-Einträge. Die `settings`, aus denen der Processor
seine Konfiguration liest, blieben dort leer. Sie werden jetzt mitkopiert — aus
derselben Quelle wie die Processors, also ohne zweite Stelle zum Pflegen.

Dazu bekommt `lib.contentBlock` zwei Partial-Pfade: Content Blocks lösen Partials
nur gegen den eigenen Ordner auf, ein Block-Template kam also an kein einziges
Partial von t3sbootstrap heran — weder `Media/AiLabel` noch den
Copyright-Hinweis. Die Pfade liegen unter der 20, die Content Blocks für den
Block selbst vergibt, ein gleichnamiges Partial im Block gewinnt also weiterhin.

Damit wären auch die Container betroffen gewesen: `background_wrapper` hätte
`null` bekommen, wo ein Array erwartet wird. Die vier Zugriffe im Processor sind
zusätzlich abgesichert, denn `lib.contentBlock` kann von jeder Installation
umdefiniert werden.

Danke an Carsten für Analyse und Lösungsvorschlag — beides trug.

### Behoben — Bootstrap-4-Reste in den Templates

Vier Klassen bzw. Attribute stammten noch aus Bootstrap 4 und waren seit dem
Wechsel auf 5 wirkungslos:

* `ImageGallery`: `ml-2` am Zoom-Overlay — ersatzlos entfernt statt in `ms-2`
  übersetzt. Die Klasse war seit dem Wechsel wirkungslos, und kein anderes
  Overlay hat einen Rand; `ms-2` hätte die Galerie nach Jahren verschoben.
* News, Tag-Liste: `badge-light` → `text-bg-light`. Die Zähler-Badge auf dem
  Tag-Button hatte keine Fläche mehr und stand als blanker Text im Button.
* News, Copyright-Toast: `data-autohide` → `data-bs-autohide`. Das Attribut
  sollte den Toast offen halten, wurde aber nicht gelesen — der Hinweis
  verschwand nach fünf Sekunden.
* Backend-Modul: `btn-block` → `w-100` an den beiden Bearbeiten-Schaltflächen.
  Im Backend gibt es kein `.btn-block`, die Buttons waren nicht durchgehend
  breit.

Dazu kommen zwei tote, aber harmlose Reste, die unangetastet bleiben:
`card-deck` in den ke_search-Ergebnisreihen (die `row-cols-*` daneben machen die
Arbeit) und `form-group` im Formular von indexed_search.

### Entfernt — drei tote Konstanten

`t3sbconcatenate` und `t3sbminify` wurden in `Sets/T3sbootstrap/setup.typoscript`
dreimal zugewiesen, aber nirgends definiert und nirgends gelesen — sie standen
als unaufgelöste `{$…}`-Platzhalter in der Konfiguration.

### Behoben — Menülink mit `_blank` landete im selben Fenster

Eine Seite vom Typ *Link* mit externer URL und „Neues Fenster“ wurde in der
Navbar mit `target="_self"` ausgegeben. Der Menüpunkt führt das von typolink
aufgelöste Ziel in `target` mit; `ConfigProcessor` las aber nur die Spalte
`pages.target`, die bei diesem Seitentyp leer bleibt. Das aufgelöste Ziel hat
jetzt Vorrang, die bisherigen Fallbacks bleiben. Die zweite Ebene las es schon
immer richtig.

Dasselbe im Button-Dropdown: dort stand `_self` fest im Code und überschrieb
das Ziel aus dem Typolink-Feld des Flexforms. Die Zeile ist entfallen, typolink
setzt das Ziel selbst.

---

## 5.3.61 — PHP-Warnung beim Container-Override

Reine Fehlerbehebung, keine neuen Funktionen.

### Behoben — „Trying to access array offset on null" ([#539](https://github.com/t3solution/t3sbootstrap/issues/539))

Die Abfrage des Page-TSconfig-Overrides

```
module.tx_t3sbootstrap.settings.pages.override.tx_t3sbootstrap_container
```

griff ungesichert durch fünf Array-Ebenen. Ist das Override nicht gesetzt — der
Normalfall —, ist bereits `$ts['module.']` null, und PHP 8 meldet bei jedem
weiteren Index eine Warnung.

Betroffen ist nicht jede Installation. Die Extension definiert den Pfad in ihrem
eigenen TypoScript (`Configuration/Sets/T3sbootstrap/setup.typoscript`), und wo
dieses greift, existieren alle fünf Ebenen — der Wert ist dann leer, aber die
Schlüssel sind da. Die Warnung tritt dort auf, wo das TypoScript im Moment des
Zugriffs nicht aufgelöst ist; gemeldet wurde sie aus dem Seiten-Modul, in dem ein
ViewHelper die Infozeile unter jedes Inhaltselement schreibt.

Dieselbe ungesicherte Kette steht auch im `BootstrapProcessor` und im
`GalleryProcessor`. Im normalen Frontend-Betrieb greift dort das TypoScript, die
Warnung bleibt also aus — unter denselben Umständen wie im Backend würde sie
aber genauso auftreten.

In dieser Form steht die Zeile seit 5.3.40 im Code; gewarnt wird ab PHP 7.4.

Alle drei sind jetzt abgesichert, zusammen mit drei gleichartigen Zugriffen in
denselben Anweisungen. Einer davon war mehr als eine fehlende Absicherung: Im
`BootstrapProcessor` prüfte `!empty($pageRecord)`, ob überhaupt ein
Seitendatensatz vorliegt — nicht, ob die Spalte gesetzt ist. Bei vorhandenem
Datensatz ohne die Spalte warnte der Ausdruck genauso.

Am Verhalten ändert sich nichts: Wo vorher eine Warnung stand, steht jetzt ein
leerer Wert, und den behandelte der Code schon vorher als „kein Override".

---

## 5.3.60 — Export und Import des kompletten Setups

Betrifft die folgenden Dateien:

```
CHANGELOG.md
composer.json
ext_emconf.php
Classes/Command/CdnToLocal.php
Classes/Command/ConfigExport.php
Classes/Command/CustomScss.php
Classes/Controller/ConfigController.php
Classes/Service/ConfigTransferService.php
Classes/Service/SystemTransferService.php
Configuration/Backend/Modules.php
Configuration/Sets/T3sbootstrap/constants.typoscript
Configuration/Sets/T3sbootstrapVersion/settings.definitions.yaml
Resources/Private/Backend/Templates/Config/List.fluid.html
Resources/Private/Backend/Templates/Config/TransferPreview.fluid.html
Resources/Private/Language/de.locallang.xlf
Resources/Private/Language/locallang.xlf
Resources/Public/Backend/Style/bestyles.css
```

### Neu — der Export umfasst jetzt auch Extension-Konfiguration, Sets und Site-Settings

Bisher war im Export nur der Konfigurations-Datensatz enthalten. Das reicht für das
eigene SCSS, nicht aber für ein vollständiges Setup: die Extension-Konfiguration liegt
in `config/system/settings.php`, die Sets und ihre Settings in `config/sites/<site>/`.
Beim Umzug auf eine andere Installation musste man beides von Hand nachziehen.

Der Export trägt diese Teile jetzt mit — als **Format-Version 2**. Dateien der
Version 1 lassen sich weiterhin importieren, sie haben die neuen Knoten einfach nicht.

Erfasst wird ausschließlich, was zu t3sbootstrap gehört: aus `settings.php` der Block
`EXTENSIONS.t3sbootstrap`, aus der `config.yaml` die Sets mit dem Präfix
`t3sbs/t3sbootstrap`, aus der `settings.yaml` die Schlüssel mit dem Präfix
`bootstrap.`. Settings anderer Extensions werden weder gelesen noch verändert.

### Neu — Import mit Vorschau statt auf Zuruf

Der Datensatz wird wie bisher direkt über den DataHandler geschrieben, dafür sind die
drei Modi da. Die beiden Datei-Anteile nicht: sie werden zuerst als Differenz
angezeigt — Schlüssel, aktueller Wert, Wert nach dem Import — und erst nach einer
zweiten Bestätigung geschrieben. Vorschau und Schreibvorgang laufen durch denselben
Code, können also nicht auseinanderlaufen.

Weitere Festlegungen:

* **Nur für Administratoren.** Das Modul ist für Redakteure zugänglich, diese beiden
  Teile betreffen aber die ganze Installation. Auch der Export gibt sie nur an
  Administratoren heraus.
* **`assetDir` und `flexformDir` werden nie importiert.** Sie gehören zum Host. Im
  Export stehen sie zur Orientierung in einem eigenen Knoten `hostSpecific`.
* **Nicht schreibbare Dateien sind kein Fehler.** Ist `settings.php` oder das
  Site-Verzeichnis nicht schreibbar, erscheint das fertige PHP- bzw. YAML-Snippet zum
  Kopieren. Dasselbe Snippet ist auch sonst erreichbar — beide Dateien liegen meist in
  der Versionsverwaltung, ein Schreibvorgang hält dort nur bis zum nächsten Deployment.
* **Die `settings.yaml` wird nie überschrieben.** Sie wird gelesen, nur die
  `bootstrap.`-Schlüssel werden ersetzt, dann wird sie vollständig zurückgeschrieben.
  Werte, die dem Set-Default entsprechen, fallen dabei heraus.

### Neu — Bestandsaufnahme der Quell-Installation

Ein Setup besteht nicht nur aus den eigenen Einstellungen: die Site hängt an Sets
anderer Extensions — Sitepackage, Iconpack, News, was auch immer eingebunden ist — und
eine Site-Konfiguration, die ein unbekanntes Set nennt, ist ungültig. Importiert man in
eine Installation, in der diese Extensions fehlen, bliebe das bisher unbemerkt.

Der Export trägt deshalb einen Knoten `environment` mit TYPO3- und PHP-Version der
Quelle sowie allen dort installierten Extensions samt Composer-Name und Version
(Core-Pakete ausgenommen, die stehen schon in der TYPO3-Version). Je Site kommt die
vollständige Set-Liste hinzu, jeweils mit der Extension, die das Set bereitstellt.

Importiert wird davon **nichts** — eine Extension kann keine andere installieren. Die
Vorschau nutzt die Liste aber als Vorab-Prüfung und nennt, was hier fehlt: unbekannte
Sets als Fehler, nicht installierte Extensions als Hinweis mit der passenden
`composer require`-Zeile.

Derselbe Bestand steht außerdem im Modul selbst, oberhalb der Export-Schaltfläche —
Sets der aktuellen Site mit der Extension dahinter, die t3sbootstrap-eigenen
gekennzeichnet, und aufklappbar die Liste der installierten Extensions. Dazu steht, aus
welcher `config.yaml` die Sets stammen und wo sie gepflegt werden. So ist vor dem Export
sichtbar, was die Datei enthält, und ein Set, dessen Extension fehlt, fällt schon in der
Quelle auf. Nur für Administratoren, die ohnehin die einzigen sind, die diese Teile
exportieren.

### Behoben — der Verweis auf die Historie führte nirgendwohin

Die Beschreibung des Transfer-Abschnitts nennt die Historie des Konfigurations-Datensatzes
als Weg, einzelne Änderungen zurückzunehmen — ohne zu sagen, wo die zu finden ist. Aus dem
Modul führte dorthin auch kein Weg. Jetzt steht neben der Beschreibung ein Link direkt auf
die Datensatz-Historie, sofern die Seite überhaupt einen Konfigurations-Datensatz hat.

### Neu — Bootstrap 5.3.9

Die Vorgabe-Version steigt von 5.3.8 auf **5.3.9**, zusammen mit den drei
Integrity-Hashes für `bootstrap.min.css`, `bootstrap.min.js` und
`bootstrap.bundle.min.js`. Betroffen sind das Site Set `T3sbootstrapVersion`, die
Konstanten des Sets `T3sbootstrap` und `BOOTSTRAPLATEST` im Kommando `customScss`.

Für Bootstrap sind es vor allem Korrekturen: Carousel-Touch ohne Pointer Events,
Carousel ohne aktiven Indikator wirft keinen Fehler mehr, ScrollSpy springt bei
verschachtelten Link-Inhalten richtig, und Tooltip- und Popover-Texte aus
Data-Attributen bleiben wörtlich erhalten. Am SCSS ändert sich nichts Brechendes.

**Zu tun beim Update:** Wer die Version in seinen eigenen Site Settings überschrieben
hat, muss dort die Hashes mit anpassen — eine neue Version mit alten Hashes liefert
eine Seite ohne CSS und ohne JS, weil der Browser die Dateien wegen SRI verwirft. Im
lokalen Betrieb (`cdnToLocal`) genügt ein Lauf des Kommandos, die geänderte Version
stößt den Neu-Download selbst an.

### Geändert — der Transfer-Abschnitt im Modul

Der Abschnitt heißt jetzt **„Konfiguration sichern und übertragen"** statt nur
„Konfiguration übertragen" — die Sicherung stand bisher erst im Kleingedruckten, obwohl
sie für die meisten der häufigere Anlass sein dürfte. Auch der einleitende Text nennt
beide Zwecke jetzt im ersten Satz.

Er zeigte bisher nur zwei Formulare. Jetzt steht darüber, was ein Export dieser
Installation überhaupt enthält:

* eine Kennzahlen-Zeile — Datensatz, Werte der Extension-Konfiguration, eigene Sets,
  Site-Settings, installierte Extensions
* vier aufklappbare Listen: Site Sets, Site-Settings, Extension-Konfiguration und
  Extension-Bestand, jede mit einem Absatz, warum sie dort steht und was mit ihr beim
  Import geschieht
* in der Set-Liste stehen die t3sbootstrap-Sets oben und gekennzeichnet, die fremden
  darunter gedämpft — importiert werden nur die eigenen
* Export und Import sitzen in je einer Karte, die des Imports in Warnfarbe, weil nur
  sie schreibt; unter dem Export steht die Kommandozeile für die Planer-Aufgabe
* ein Link auf die Historie des Konfigurations-Datensatzes, siehe unten

Die beiden Teile, die ein Import tatsächlich schreibt — Site-Settings und
Extension-Konfiguration — waren vorher nirgends sichtbar, während der nicht
importierte Extension-Bestand aufgelistet war. Das stand genau verkehrt herum.

### Behoben — Konflikt mit anderen SCSS-Compilern (#537)

Zwei Fehler, die zusammen jede Installation trafen, in der eine weitere Extension
SCSS kompiliert — `ws_scss` etwa.

Der erste: t3sbootstrap bringt scssphp 1.12 unter `Contrib/` mit und lädt es nur,
wenn die Klasse noch nicht existiert. Hatte eine andere Extension ihre eigene
Fassung zuerst geladen, arbeitete unser Parser mit deren Compiler weiter — in 2.x
verlangt `registerFunction()` aber drei Argumente statt zwei, und eigene Funktionen
bekommen Wertobjekte statt der alten Array-Form. Ergebnis war ein Fatal beim
Seitenaufruf. Der Parser prüft jetzt die geladene Version und tritt beiseite, wenn
es nicht die mitgelieferte ist; die andere Extension kompiliert dann weiter wie
zuvor, und ein Hinweis landet im Log. Eigenes SCSS von t3sbootstrap steht in dieser
Konstellation nicht zur Verfügung — stattdessen wird die lokale `bootstrap.min.css`
eingebunden. Ohne diesen Rückfall käme die Seite ganz ohne Bootstrap: Die TypoScript-
Bedingung, die das eigene SCSS einbindet, schließt `bootstrap.min.css` aus.

Der zweite: `PreProcessHook` lief über sämtliche `cssLibs` und `cssFiles` der Seite
und schickte jede Datei mit der Endung `scss` durch unseren Parser — auch die eines
fremden Sitepackages. t3sbootstrap hat damit die SCSS-Kompilierung der ganzen
Installation an sich gezogen, unabhängig davon, ob „Enable Custom SCSS" an war.
Angefasst werden jetzt nur noch Dateien unterhalb des eigenen Asset-Verzeichnisses.

Dazu passend: `url()` löst jetzt auch `EXT:`-Pfade auf. Bei `@import` ging das längst,
bei `url()` nicht — wer eine Schrift aus seinem Sitepackage einbinden wollte, hatte
keinen Weg dorthin. `url(EXT:mein_sitepackage/Resources/Public/Fonts/x.woff2)`
funktioniert jetzt und wird in Composer-Installationen zum passenden
`_assets/<hash>/`-Pfad aufgelöst.

### Geändert — die ausgelagerten Konstanten als Tabelle

Der Abschnitt gab bisher den erzeugten TypoScript-Block roh aus: 137 Zeilen
`bootstrap.config.*`, aus denen nicht hervorgeht, was die einzelne Konstante bewirkt.
Jetzt steht dort eine Tabelle aus Konstante, Wert und dem Feld, aus dem der Wert stammt
— mit dessen Beschriftung und, wo vorhanden, dessen Beschreibung aus der TCA, also in
der Sprache des Backends statt als Schlüssel.

Jede Zeile hat rechts einen Stift. Er öffnet den Konfigurations-Datensatz mit
`columnsOnly`, also mit genau diesem einen Feld im Formular, und führt nach dem
Speichern ins Modul zurück. Bei mehreren Site-Roots zeigt der Link auf den Datensatz des
jeweiligen Bedingungsblocks.

Das gilt für jedes Feld, unabhängig vom eingestellten Konfigurationstyp. FormEngine löst
`columnsOnly` sonst nur gegen das `showitem` des aktuellen Typs auf — ein Feld einer
anderen Gruppe hätte eine leere Maske geöffnet. Die Typen sind aber eine Ansichts-
umschaltung auf ein und demselben Datensatz, keine Datensatzarten, und die Konstanten
entstehen aus allen Spalten der Tabelle. Der FormDataProvider `ShowColumnsOfAnyType`
ergänzt deshalb die angeforderte Spalte im `showitem`, sofern der aktuelle Typ sie nicht
ohnehin zeigt — nur bei einer `columnsOnly`-Anfrage auf diese eine Tabelle; ein
vollständiges Bearbeitungsformular bleibt unberührt.

`bootstrap.config.recordType` steht nicht mehr in der Tabelle. Die Konstante sagt nur,
auf welche Ansicht der Datensatz zuletzt eingestellt war — über die Konstanten selbst sagt
sie nichts, und seit der Stift ohnehin jedes Feld erreicht, auch über deren Bearbeitbarkeit
nicht mehr. Im rohen TypoScript darunter ist sie weiterhin enthalten.

Im Einzelfeld-Formular blenden sich **Neu** und **Löschen** aus. Der ButtonBar-Listener
erkannte diesen Fall bisher nicht, weil der Stift-Link keine Seiten-ID trägt; er prüft
jetzt zusätzlich auf `columnsOnly`. Eine Maske, die eine einzelne Einstellung zeigt, ist
kein Ort, an dem man den ganzen Konfigurations-Datensatz löscht.

Einen Stift bekommt, was in irgendeinem Typ ein Formularfeld hat. Spalten, die in keinem
`showitem` vorkommen, bleiben außen vor — `homepage_uid` ist der Fall dafür: Der Wert
wird von der Extension gepflegt und entscheidet darüber, ob ein Datensatz überhaupt
Konstanten erzeugt. `navbarBreakpointWidth` hat keine eigene Spalte, der Stift führt
deshalb auf `navbar_breakpoint`, aus dem der Wert abgeleitet wird.

Das rohe TypoScript bleibt erreichbar — zum Übernehmen in die eigenen Konstanten braucht
man es weiterhin — steht jetzt aber aufklappbar unterhalb der Tabelle.

### Geändert — Farbe und Aufbau der beiden Abschnitte

Beide Abschnitte haben eine durchgehende Akzentfarbe bekommen, abgeleitet aus dem Violett
der Extension und für den Dunkelmodus aufgehellt. Die Kennzahlen sind Kacheln mit Symbol,
die vier Teile des Exports je eine Karte mit Symbol und Anzahl im Kopf, die lange
Konstanten-Tabelle einen mitlaufenden Kopf und eine Zeilenhervorhebung unter dem Zeiger.
Alles hängt an der Klasse `t3sb-transfer`, das übrige Backend bleibt unberührt.

### Behoben — ein Export über die ganze Installation ließ sich in eine Seite importieren

`t3sbootstrap:configExport` ohne `--pid` schreibt die Datensätze **aller** Root-Seiten in
eine Datei. Der Import schreibt dagegen alles auf **eine** Zielseite. Beides zusammen legte
die Konfigurationen fremder Root-Seiten als Kopien auf der Zielseite ab — jede mit der
`homepage_uid` ihrer eigenen Root-Seite. Danach zeigte auf der Zielseite kein Datensatz mehr
auf sie selbst, und die ausgelagerten Konstanten blieben leer.

Der Import weist eine solche Datei jetzt ab und nennt die enthaltenen Seiten. Das Kommando
sagt beim Export über die ganze Installation dazu, dass die Datei eine Sicherung ist und für
einen Transfer `--pid` gehört.

### Behoben — der Import ordnete mehrere Konfigurations-Datensätze falsch zu

Eine Seite kann mehrere Konfigurations-Datensätze tragen, einen je Typ — `general`,
`navbar`, `jumbo` und so weiter. Der Import im Modus *Aktualisieren* ging bisher davon aus,
dass es nur einen gibt: Er aktualisierte den mit der kleinsten uid, **löschte alle übrigen**
und legte sie aus dem Export sofort wieder neu an. Unterm Strich standen danach zwar wieder
gleich viele Datensätze da, aber mit neuen uids und ohne ihre Historie. Die Meldung
*„2 überzählige Konfiguration(en) gelöscht"* beschrieb außerdem etwas, das derselbe Lauf
gleich wieder rückgängig machte.

Jetzt wird jeder Datensatz des Exports zuerst dem Datensatz **desselben Typs** auf der
Zielseite zugeordnet. Was danach übrig bleibt, wird der Reihe nach verteilt — denn der Typ
ist in dieser Tabelle nur ein Umschalter dafür, welche Feldgruppe das Formular zeigt, und
derselbe Datensatz kann heute auf `navbar` und morgen auf `general` stehen. Angelegt wird
ein Datensatz erst, wenn die Zielseite keinen freien mehr hat; gelöscht nur, was dann noch
ohne Partner dasteht. uids und Historie bleiben in allen anderen Fällen erhalten.

### Behoben — der Export trug Spalten mit, die kein Import schreiben kann

Der Export las die ganze Datenbankzeile. Spalten, die die TCA nicht kennt — ein Rest aus
einer älteren Version oder eine, die der Core selbst erzeugt — landeten damit in der Datei
und wurden beim Einlesen wieder verworfen, pro Datensatz mit einer eigenen Meldung
*„Übersprungene Felder"*. Jetzt werden sie gar nicht erst exportiert. Die Meldung bleibt
für den Fall, für den sie gedacht ist: einen Export aus einer neueren Version.

Nebenbei tragen die Meldungen dieser Klasse jetzt echte Umlaute statt `ae`, `oe` und `ue`.

### Neu — Kommando `t3sbootstrap:configExport`

Derselbe Export als Datei, für Planer oder Deployment-Skript. Ohne `--file` landet er
in `var/transfer/`, also außerhalb des öffentlichen Verzeichnisses. Die Datei beschreibt
das Erscheinungsbild und den Extension-Bestand der Installation — sie enthält keine
Zugangsdaten, gehört aber trotzdem nicht ins öffentliche Verzeichnis.

### Behoben — die Beschreibung von cdnToLocal nannte das Sitepackage

Im Planer-Dialog und in `vendor/bin/typo3 list` stand bei `t3sbootstrap:cdnToLocal`
noch *„Write required CSS and JS into the configured site package"*. Ein Sitepackage
beschreibt das Kommando seit 5.3.50 nicht mehr; jetzt heißt es *„Write the required
CSS, JS and fonts into the asset directory"*.

---

## 5.3.59 — Asset-Verzeichnis konfigurierbar

Betrifft die folgenden Dateien:

```
CHANGELOG.md
composer.json
ext_conf_template.txt
ext_emconf.php
ext_localconf.php
readMe.md
releaseNote.pdf
Classes/Command/CdnToLocal.php
Classes/Command/CustomScss.php
Classes/Controller/AbstractController.php
Classes/Hooks/PageRenderer/PreProcessHook.php
Classes/Middleware/EnsureGeneratedFiles.php
Classes/Service/AssetPathService.php
Classes/Service/CompileService.php
Classes/Updates/LegacyAssetLocationUpgradeWizard.php
Configuration/Sets/T3sbootstrap/settings.definitions.yaml
Resources/Private/Language/de.locallang.xlf
Resources/Private/Language/locallang.xlf
```

### Neu — Asset-Verzeichnis konfigurierbar

In `typo3temp/assets/t3sbootstrap/` liegen zwei Dinge mit gegensätzlicher
Lebensdauer. **Abgeleitete** Dateien — TypoScript, eigenes SCSS, kompiliertes
CSS — schreibt die Middleware seit 5.3.50 aus dem Konfigurations-Datensatz neu.
**Downloads** — CDN-Assets und Bootstrap-Quellen — brauchen Netz und kommen nie
von selbst zurück. Weil beide im selben Verzeichnis liegen, gilt die
Wegwerf-Regel von `typo3temp/` auch für die Downloads.

Die Extension-Konfiguration hat deshalb einen neuen Eintrag:

```
assetDir = uploads/t3sb-assets/
```

Leer gelassen bleibt alles wie bisher. Steht dort ein Pfad, wandert das ganze
Verzeichnis dorthin — alles zusammen, damit die relativen `@import`-Pfade
zwischen `T3SB-SCSS` und `T3SB-Bootstrap` weiter stimmen. Vorbild ist
`flexformDir`, in 5.3.50 aus demselben Grund konfigurierbar geworden.

**Die Wahl des Verzeichnisses ist in TYPO3 v14 nicht frei.** Asset-Referenzen
liefert der Core nur noch aus den Pfaden aus, die das App-Package
veröffentlicht — `DefaultAppResources.php` nennt genau drei:

```
_assets
uploads
typo3temp/assets
```

Dazu kommt `fileadmin/`, das über die Datei-Storage aufgelöst wird. Alles andere
unterhalb von `public/` lässt `ResourceCollection::definitionForPath()` mit
`SystemResourceDefinitionNotFoundException` auflaufen, der Core verwirft die
Referenz **ohne Fehlermeldung**, und die Seite kommt unformatiert. Wer trotzdem
ein eigenes Verzeichnis will, braucht dafür eine `PublicResourceDefinition` in
`config/system/resources.php`.

Damit bleibt `uploads/` die Empfehlung: vom Core freigegeben, nicht wegwerfbar,
keine FAL-Storage — also für Redakteure unsichtbar und nicht in `sys_file`
indiziert — und in Deployments ohnehin ein persistentes Verzeichnis. `_assets`
fällt weg, das schreibt der Composer-Installer bei jedem Lauf neu. Ein Pfad
unter `fileadmin/` funktioniert, wird aber als Datei indiziert und taucht im
Dateilisten-Modul auf.

An der `.htaccess` ist nichts zu tun: Die letzte Rewrite-Regel greift nur, wenn
die angeforderte Datei **nicht** existiert, vorhandene Dateien liefert Apache
also direkt aus. `uploads/` steht dort ohnehin in der Liste der bekannten
Verzeichnisse.

Weil ein Pfad unter `fileadmin/` als FAL-Referenz ankommt, kann
`CompileService::resolveAbsolutePath()` jetzt auch `FAL:<storage>:<identifier>`
auflösen — bisher kannte die Methode nur `PKG:` und das Ergebnis war ein Pfad
wie `public/FAL:1:/…`, an dem der SCSS-Compiler scheiterte.

Im Code war dafür wenig zu tun: Der Pfad stand schon seit 5.3.50 an genau einer
Stelle, in `AssetPathService`. TypoScript und Fluid bekommen ihn als Konstante
`{$bootstrap.assetPath}` aus `ext_localconf.php` — dort steht jetzt der
aufgelöste Wert statt der Vorgabe, damit `includeCSS`, `includeJS` und die
beiden `@import` der generierten TypoScript-Dateien mitwandern. Hart verdrahtet
waren darüber hinaus nur zwei Werte, beide für das kompilierte CSS — das Zielverzeichnis und die vier `../`-Schritte zurück
zur Document Root, mit denen der SCSS-Compiler `url()`-Angaben umschreibt. Die
Schritte werden jetzt gezählt statt angegeben:

```php
str_repeat('../', substr_count(trim($this->getCssRelPath(), '/'), '/') + 1);
```

Ungültige Werte — ein absoluter Pfad, ein Schema, ein `..` — fallen stumm auf
den Standard zurück statt den Aufruf zu beenden. An diesem Wert hängt jede Datei
der Extension; ein Tippfehler in der Extension-Konfiguration darf die Seite
nicht abschalten.

**Der wiederkehrende Planer-Task aus 5.3.58 kann danach weg.** Er war nur dafür da,
ein geleertes `typo3temp/` wieder aufzufüllen; liegt das Verzeichnis woanders, gibt es
nichts mehr zu reparieren. Stehen lassen schadet nicht, er meldet dann dauerhaft
„Nothing to do". Unberührt bleibt der gelegentliche Lauf ohne die Option, mit dem die
gleitenden CDN-Versionen nachkommen — der hat mit dem Ablageort nichts zu tun.

Die beiden Hinweise des Backend-Moduls, die bisher fest `typo3temp/assets/t3sbootstrap/`
nannten, nennen jetzt das tatsächlich konfigurierte Verzeichnis — der Pfad kommt als
Argument in die Übersetzung. Dasselbe gilt für die Beschreibung im Settings-Editor, die
readMe und den Text des Upgrade-Wizards: Sie behaupteten den Pfad als feststehend.
### Behoben — fünf Beschreibungen in der Extension-Konfiguration waren abgeschnitten

Das Install Tool zerlegt eine Kommentarzeile in `ext_conf_template.txt` an `;`. Steht im
Labeltext selbst eines, endet die Anzeige dort. Betroffen waren *Vertical header*,
*Content indent*, *RTE Badge*, *RTE Color* und das neue *Asset directory* — bei allen
fünf fehlte der letzte Satz, und beim Asset-Verzeichnis ausgerechnet der Teil, der sagt,
was ohne eigene `PublicResourceDefinition` passiert und welche Kommandos danach laufen
müssen. Die Semikolons sind durch Gedankenstriche ersetzt, die Texte sind unverändert.

Dazu die Beschreibungen der beiden `--if-needed`-Optionen, die im Planer-Formular
stehen — sie erklärten den wiederkehrenden Task zur Antwort auf einen Hoster, der
`typo3temp/` leert, und nennen jetzt `assetDir` als den direkteren Weg.

**Nach einer Änderung sind die Dateien am neuen Ort noch nicht vorhanden.**
Einmal `t3sbootstrap:cdnToLocal` und `t3sbootstrap:customScss <Rootseiten-ID>`
laufen lassen, dann Cache leeren. Die alten Dateien bleiben liegen, wo sie
waren, und dürfen von Hand weg.

---

## 5.3.58 — Sektionsindex als Pillen, Downloads nur bei Bedarf, Untertitel optional, Card-Footer mit RTE, Klassen-Liste scrollt, Höhe des Background-Wrappers

Betrifft die folgenden Dateien:

```
CHANGELOG.md
composer.json
ext_emconf.php
ext_tables.sql
releaseNote.pdf
Classes/Command/CdnToLocal.php
Classes/Command/CustomScss.php
Classes/DataProcessing/ConfigProcessor.php
Classes/Domain/Model/Config.php
Classes/EventListener/AssetRenderer/IsInline.php
Classes/Service/AssetStateService.php   (neu)
Classes/Service/CdnAssetMap.php   (neu)
Classes/Utility/BackgroundImageUtility.php
Configuration/TCA/Overrides/tt_content_newCType.php
Configuration/TCA/tx_t3sbootstrap_domain_model_config.php
Configuration/TypoScript/Page/Template.typoscript
Resources/Private/Language/de.locallang_db.xlf
Resources/Private/Language/locallang_db.xlf
Resources/Private/Partials/Content/Card/ProfileCard.fluid.html
Resources/Private/Partials/Page/Pills.fluid.html   (neu)
Resources/Private/Partials/Page/Title.fluid.html
Resources/Private/Templates/Container/BackgroundWrapper.fluid.html
Resources/Private/Templates/Container/CardWrapper.fluid.html
Resources/Private/Templates/Content/Card.fluid.html
Resources/Public/JavaScript/ESM/rte_ckeditor/classes-plugin.js
Resources/Public/Styles/t3sbootstrap.css
```

### Neu — Sektionsindex als Pillen

Die Sidebar-Auswahl im Konfigurations-Datensatz hat einen dritten Wert bekommen,
links wie rechts: **sectionmenu as pills**. Derselbe Sektionsindex wie bisher, nur
anders dargestellt — je Abschnitt eine nummerierte Pille, die ihren Titel zeigt,
sobald der Zeiger darauf liegt oder der Fokus per Tastatur darauf springt. Den
Abschnitt, in dem man gerade steht, markiert Scrollspy allein über die Farbe: Er
fährt nicht aus, sonst würde sich das Menü beim Scrollen von selbst bewegen.

Umgesetzt als eigenes Partial `Page/Pills.fluid.html`. Mehr war nicht nötig: Das
Backend-Layout rendert `Page/{config.sidebar.left}`, der Wert des Feldes ist also
bereits der Partial-Name — kein `f:switch`, keine Verzweigung.

Das `div` behält bewusst die id `sectionmenu`: Scrollspy und das Anker-Scrollen in
`Page/Assets.fluid.html` hängen daran, beides funktioniert damit unverändert. Die
Nummer ist ein CSS-Zähler und kein Schleifenindex — die Schleife überspringt
Elemente ohne Überschrift, ein Index aus `f:for` würde also springen.

Der Titel wird mit `display` geschaltet und nicht hinter einer Breite hervorgeholt.
Die erste Fassung hatte ihn über `max-width` aufgezogen, damit das Aufklappen
animiert — das verlangt `overflow:hidden`, und genau diese Begrenzung hat lange
Titel abgeschnitten, bei jedem Wert. Ohne sie ist die Pille schlicht so breit wie
ihr Inhalt und legt sich über die Seite. Dass ein `display:none` den Titel aus dem
Accessibility-Baum nimmt, fängt ein `aria-label` am Link ab; im Markup steht er
ohnehin weiterhin, Suchmaschinen sehen ihn also.

Die Farbe der aktiven Pille hängt an einer eigenen Variablen:

```css
:root{ --t3sb-pill-active-color:#ffc107; }
```

Bewusst nicht `--bs-warning` — die Variable ist auf der Seite an vielen Stellen in
Gebrauch, diese hier lässt sich pro Site überschreiben, ohne die Bootstrap-Palette
anzufassen.

Unter 922px Viewport-Breite wird das Menü ausgeblendet. Eine offene Pille ist dort
breiter als das Fenster, und die Abschnitte liegen ohnehin nur einen kurzen Scroll
auseinander. `display:none`, nicht `visibility:hidden`, damit es auch aus der
Tab-Reihenfolge verschwindet.

Angeregt durch eine Umsetzung auf ordino.at, die dasselbe mit eigenem Markup und
eigenem JavaScript im Konfigurations-Datensatz gelöst hat: Dort schreibt ein
`onmouseover` den Titel aus einem `data`-Attribut in das Badge hinein und nimmt ihn
danach wieder heraus. Hier braucht es dafür kein JavaScript.

### Neu — Untertitel optional

Unter *Seitentitel (h1)* steht ein neuer Schalter: **Untertitel ebenfalls
ausgeben**. Das Seitenfeld „Untertitel" erscheint dann unter dem Seitentitel, mit
der Farbe aus `tx_t3sbootstrap_subtitlecolor` wie bisher.

Bisher gab es dafür keine Wahl — der Untertitel wurde immer ausgegeben, sobald das
Feld gefüllt war.

#### Geändertes Markup

Der Untertitel ist jetzt ein Absatz und keine Überschrift mehr:

```html
<hgroup>
	<h1 class="display-1">Seitentitel</h1>
	<p class="display-4 page-subtitle mb-2">Untertitel</p>
</hgroup>
```

Vorher stand dort eine `h2.display-4`. Eine Überschrift kündigt einen Abschnitt
an — der Untertitel tut das nicht, er gehört zur `h1`. Die alte Fassung erzeugte
damit einen Gliederungspunkt für einen Abschnitt, den es nicht gibt, belegte die
Ebene `h2` vor dem ersten echten Inhaltsabschnitt und tauchte in der
Überschriften-Navigation von Screenreadern als eigener Sprungpunkt auf. `hgroup`
ist im HTML-Standard genau für diesen Fall vorgesehen: eine Überschrift plus
beliebig viele Absätze.

Optisch ändert sich nichts — `display-4` ist eine Schriftgrößen-Utility und wirkt
auf einem `p` identisch. `mb-2` gleicht aus, dass Reboot einem `p` unten 1rem gibt
und einer Überschrift 0.5rem.

**Achtung bei eigenen Styles:** Projekt-CSS, das `.page-title h2` anspricht,
greift nicht mehr. Ziel ist jetzt `.page-subtitle` — eine Klasse, die es vorher
gar nicht gab. In der Extension selbst gibt es keine solche Regel.

Daraus folgt eine Ungleichheit bei den Standardwerten, und die ist Absicht:

| | Wert |
|---|---|
| TCA, `page_titlesubtitle` | `0` |
| Datenbank, `ext_tables.sql` | `1` |

Beim Update füllt die Datenbank die neue Spalte in allen vorhandenen Datensätzen
mit ihrem eigenen Standard. Bestehende Installationen geben den Untertitel also
weiter aus wie bisher — ein Standard von `0` hätte ihn auf jeder Seite entfernt,
die einen hat. Neue Konfigurations-Datensätze entstehen über das TCA und starten
mit dem Schalter aus.

**DB-Update nötig** — die Spalte `page_titlesubtitle` kommt neu dazu.

### Neu — Card-Footer mit Rich-Text-Editor

Das Feld `tx_t3sbootstrap_cardfooter` war ein einzeiliges Eingabefeld über
`varchar(255)`. Im Fuß einer Karte steht aber typischerweise ein Link, eine
Mailadresse oder eine Zeile mit Formatierung — dafür war es zu klein und zu
schlicht. Es ist jetzt ein RTE-Feld:

```php
'tx_t3sbootstrap_cardfooter' => [
    'config' => [
        'type' => 'text',
        'cols' => 80,
        'rows' => 5,
        'softref' => 'typolink_tag,email[subst],url'
    ],
],
```

Der Editor selbst kommt über die `columnsOverrides` des CTypes `t3sbs_card` mit
`enableRichtext => true` — so wie bei `bodytext` und `tx_t3sbootstrap_bodytext`.
`softref` sorgt dafür, dass Links aus diesem Feld im Reference Index und beim
Export mitgezählt werden.

**DB-Update nötig** — die Spalte wird von `varchar(255)` auf `text` erweitert.

Bei der Ausgabe gibt es eine Besonderheit, die mehr als dieses Feld betrifft: Ein
RTE-Feld darf **nicht** durch das Partial `Content/Field` laufen. Das verwendet
`f:sanitize.html()` und ruft `parseFunc` nicht auf — `t3://`-Links bleiben damit
unaufgelöst im Markup stehen. Im Haupttemplate übernimmt deshalb die Record-API:

```html
<f:variable name="cardFooter">{record -> f:render.text(field: 'tx_t3sbootstrap_cardfooter')}</f:variable>
```

ausgegeben mit `{cardFooter -> f:format.raw()}`. `CardWrapper` und `ProfileCard`
haben keinen Zugriff auf `record` und nehmen `f:format.html()`, was `parseFunc`
ebenfalls durchläuft.

---

### Neu — Downloads nur noch bei Bedarf

`typo3temp/` ist im Core ausdrücklich als wegwerfbar deklariert, und gemanagte
Hoster leeren das Verzeichnis bei jedem automatischen Update. Seit 5.3.50 schreibt
eine Middleware das generierte TypoScript und das eigene SCSS danach selbst neu —
die **Downloads** aber nicht: CDN-Assets und Bootstrap-Quellen brauchen Netz, und
ein Seitenaufruf darf darauf nicht warten. Bis hierher blieb nur, die beiden
Kommandos nach jedem Update von Hand zu starten. Bei einem Hoster, dessen
Update-Zeitpunkt man nicht kennt, gibt es dafür keine Stelle.

Beide Kommandos nehmen deshalb jetzt `--if-needed` und steigen ohne Netzzugriff
wieder aus, wenn es nichts zu tun gibt. Ein wiederkehrender Scheduler-Task wird
damit billig genug für einen Takt von 15 Minuten:

```
vendor/bin/typo3 t3sbootstrap:cdnToLocal --if-needed
vendor/bin/typo3 t3sbootstrap:customScss <Rootseiten-ID> --if-needed
```

**Die Regel dafür ist eine Zeile:** steht der Befehl in einem Zeitplan, dann mit
der Option — tippt ihn jemand selbst, dann ohne. Ein Zeitplan läuft blind und oft,
der braucht die Bremse; von Hand getippt wird der Befehl, *weil* etwas fehlt, und
soll dann laden statt „Nothing to do" zu melden.

Geprüft wird der **Zustand**, nicht die TYPO3-Version. Die wäre der falsche
Auslöser, und zwar in beide Richtungen: `typo3temp/` wird geleert, ohne dass sich
die Version ändert — Cache-Flush, „Remove Temporary Assets", ein Deployment ohne
Code-Änderung — und die Version ändert sich, ohne dass die Dateien verschwinden.
`cdnToLocal` sieht deshalb jede erwartete Datei nach und vergleicht zusätzlich
einen Fingerprint über Versionen, Integrity-Hashes, Schriften und Schnitte;
`customScss` prüft die Bootstrap-Quelldatei, die Include-Datei
`bootstrap-<uid>.scss` und einen Fingerprint aus Bootstrap-Version, Bootswatch,
den Optimize-Flags und der Extension-Version — letztere, weil die relativen
`@import`-Pfade der Include-Datei aus dem Code kommen und ein Update sie ändern
kann.

Der Fingerprint liegt in `sys_registry`, also in der Datenbank — sie übersteht
genau das, was `typo3temp/` nicht übersteht. **Ein fehlgeschlagener Download
speichert ihn nie.** Sonst wäre ein kaputter Zustand als geprüft vermerkt, der
nächste Lauf würde ihn überspringen und die Aufgabe bliebe grün; so bleibt sie
rot und versucht es weiter.

`customScss` steigt bewusst **vor** dem gesamten Block aus, nicht erst vor dem
GitHub-Download. Der Lauf endet damit, das kompilierte CSS zu löschen — neu gebaut
wird es erst beim nächsten Frontend-Aufruf. Viertelstündlich hätte das bedeutet,
dass praktisch dauernd jemand auf den Compile wartet.

**Einmal im Monat ohne die Option.** Angaben wie `swiper: 12` oder `jarallax: 2`
sind gleitend, das CDN löst sie beim Abruf auf die neueste 12.x bzw. 2.x auf. Für
den Fingerprint sieht die Einstellung „12" dabei immer unverändert aus — neue
Unterversionen kommen also nur bei einem bedingungslosen Lauf an.

Unterwegs ist aus `CdnToLocal` eine 109-zeilige `if`-Kette verschwunden. Welche
Datei von welcher URL kommt, stand dort als Code; jetzt steht es in der reinen
Klasse `CdnAssetMap` und ist damit die einzige Quelle für den Download, für die
Fehlt-Prüfung und für das neue `--dry-run`, das die vollständige Liste ausgibt,
ohne etwas zu laden:

```
vendor/bin/typo3 t3sbootstrap:cdnToLocal --dry-run
```

Praktisch auch, um eine Firewall-Freigabe zu beantragen.

### Behoben — Einträge am Ende der Klassen-Liste nicht anklickbar

Gemeldet von wini2 in [#529](https://github.com/t3solution/t3sbootstrap/issues/529).

Das Panel des Werkzeugs *Klassen* hatte keine Höhenbegrenzung. CKEditors
`.ck-dropdown__panel` bringt von sich aus keine mit, die Liste wächst also
unbegrenzt über den Viewport hinaus — und was unten herausragt, lässt sich nicht
mehr anklicken, weil nichts scrollt.

Mit der mitgelieferten `t3sbClassPicker`-Liste sind das bereits 22 Zeilen: 17
Schalter in den Gruppen *Zeile* (7), *Spalte* (6) und *Div* (4), dazu drei
Überschriften und zwei Trenner. Bis 5.3.56 gab es zwei Gruppen und es ging
knapp; die dritte aus 5.3.57 hat es ausgelöst. Da die Liste projektseitig
beliebig lang werden darf, war eine Begrenzung ohnehin fällig.

Das Panel trägt jetzt die Klasse `t3sb-classes-panel`, gesetzt über
`dropdown.panelView.extendTemplate()`, und dazu kommt eine Regel:

```css
.ck.ck-dropdown__panel.t3sb-classes-panel .ck-list {
	max-height: min(60vh, 420px);
	overflow-y: auto;
}
```

Bewusst auf das eigene Panel beschränkt: Ein blankes `.ck-list` hätte jedes
Dropdown im Editor getroffen, auch die des Cores und fremder Extensions.
`min(60vh, 420px)` statt eines festen Werts, damit die Begrenzung auf einem
niedrigen Fenster nicht selbst zum Problem wird.

Nur CSS und ein Attribut — keine neuen Spalten, kein Upgrade-Wizard, kein
geändertes Markup. Nach dem Update genügt **Cache leeren**.

### Behoben — Background-Wrapper ohne Höhe, wenn `disableInlineJs` gesetzt ist

Gemeldet von ProWebs in [#534](https://github.com/t3solution/t3sbootstrap/issues/534).

Die Zusatzhöhe eines Background-Wrappers wurde als Inline-Script registriert:

```php
$inline = '"'.$uid.'":"'.$flexconf['addHeight'].'",';
$this->assetCollector->addInlineJavaScript('addheight-'.$uid, $inline);
```

Für sich genommen ist das kein JavaScript, sondern ein halbes Objekt. Gültig wurde
es erst dadurch, dass `IsInline` alle diese Fragmente einsammelt und zu
`TYPO3.settings.ADDHEIGHT` zusammensetzt. Genau dieser Listener steigt aber sofort
aus, sobald `disableInlineJs` oder `disableAssetRenderer` gesetzt ist — und dann
schreibt der Core das Fragment roh in die Seite:

```html
<script>"4711":"600",</script>
```

Ein Syntaxfehler. `TYPO3.settings.ADDHEIGHT` entsteht nie, `t3sbAddHeight()` bricht
beim Zugriff darauf ab, `min-height` wird nie gesetzt, und der Wrapper fällt auf die
Höhe seines Inhalts zusammen.

**Kein Folgefehler eines Updates.** Die Einstellung `disableInlineJs` gibt es seit
5.3.4 (Februar 2024), das Fragment seit 4.5.5 — die Kombination war die ganze Zeit
kaputt. Sichtbar wird sie erst, sobald die Einstellung gesetzt ist.

Die Höhe steht jetzt als `data-addheight` am Wrapper selbst, und `t3sbAddHeight()`
liest sie dort:

```html
<div id="bg-img-4711" class="background-image enableAutoheight" data-addheight="600">
```

Damit entfällt die Krücke vollständig: keine Inline-Fragmente mehr, kein
`TYPO3.settings.ADDHEIGHT`, und der `addheight`-Zweig in `IsInline` ist raus. Die
Autohöhe funktioniert damit in jeder Kombination der Asset-Einstellungen.

Gleich mit behoben: Die Funktion hatte den Wert nie zum Element gesucht, sondern
über alle Einträge iteriert und den letzten behalten —

```js
claimsArray.forEach(function (item, index) { addHeight = parseInt(item[1]); });
```

Bei zwei Background-Wrappern mit verschiedenen Zusatzhöhen bekamen also beide den
Wert des letzten. Der Schlüssel hätte auch gar nicht gepasst: Das Element heißt
`bg-img-4711`, der Schlüssel war `4711`.

Nach dem Update **Cache leeren**.

---

### Behoben — Root-Seite blieb in der Navbar immer aktiv

Die Root-Seite liegt in der Rootline **jeder** Seite, TYPO3 meldet sie im
`ITEM_STATE` also auf jeder Unterseite als `ACT`. Sie bekam damit dauerhaft
`parent-active` — und diese Klasse ist für Links der obersten Ebene identisch
gestaltet wie `active`:

```css
.navbar-nav .nav-link.parent-active{color:var(--bs-navbar-active-color)}
```

„Home" sah deshalb auf jeder Unterseite nach der aktuellen Seite aus. Jetzt darf
nur noch `current` die Root-Seite hervorheben:

```php
$isHome = (int)($navbarMenu['data']['uid'] ?? 0) === (int)$vars['homepageUid'];

$item['activeClass'] = match(true) {
    !empty($navbarMenu['current']) && !empty($navbarMenu['active']) => ' active',
    !empty($navbarMenu['active']) && !$isHome                       => ' parent-active',
    default                                                         => '',
};
```

Untermenüs sehen die Root-Seite ohnehin nie, die Ausnahme greift also nur dort,
wo sie gebraucht wird. Nach dem Update **Cache leeren**.

---

### Behoben — die Optimize-Einstellungen wirkten nie

Das Site Set *T3S Bootstrap – BOOTSTRAP OPTIMIZE* soll einzelne
Bootstrap-Komponenten aus dem kompilierten CSS heraushalten, indem ihre
`@import`-Zeile auskommentiert wird. Gelesen wurden die Flags aber unter dem
falschen Pfad:

```php
if ( !empty($settings['optimize']) ) {
```

`$settings` hält die gesamte Settings-Struktur, die Flags liegen unter
`settings.bootstrap.optimize`. Die Bedingung war damit immer falsch, die Schleife
lief nie, und keine einzige Komponente wurde je entfernt — seit es das Set gibt.

**Verhaltensänderung.** Wer Häkchen entfernt hatte, bekam trotzdem das
vollständige Bootstrap-CSS. Nach diesem Update greift die Einstellung tatsächlich:
Das CSS wird kleiner, und abgewählte Komponenten sind weg. Wer sich
zwischenzeitlich auf die vollen Stile verlassen hat, prüft die Auswahl im
Settings-Editor einmal nach und lässt `t3sbootstrap:customScss <Rootseiten-ID>`
laufen.

Gleich mit behoben: Der Schritt kommentierte Zeilen nur aus und nahm das nie
zurück. Solange die Quellen bei jedem Lauf frisch heruntergeladen wurden, fiel das
nicht auf. Mit dem Download-Riegel aus diesem Release wäre daraus ein Fehler
geworden — ein wieder gesetztes Häkchen hätte keine Wirkung mehr gehabt, und die
`// `-Präfixe hätten sich mit jeder Änderung gestapelt. Der Eintragspunkt wird
deshalb vor dem Auskommentieren normalisiert:

```php
$customContent = (string)preg_replace('~^//\s*(@import\s)~m', '$1', $customContent);
```

Damit ist der Schritt wiederholbar und umkehrbar, ohne dass dafür neu
heruntergeladen werden muss.

---

## 5.3.57 — Div als Block im RTE, Navigationstitel als h1

Betrifft die folgenden Dateien:

```
CHANGELOG.md
composer.json
ext_conf_template.txt
ext_emconf.php
ext_tables.sql
releaseNote.pdf
Classes/Backend/EventListener/RTE/FeatureToggles.php
Classes/DataProcessing/ConfigProcessor.php
Classes/Domain/Model/Config.php
Classes/EventListener/AssetRenderer/IsInline.php
Configuration/RTE/Default.yaml
Configuration/TCA/tx_t3sbootstrap_domain_model_config.php
Resources/Private/Language/de.locallang_db.xlf
Resources/Private/Language/locallang_db.xlf
Resources/Private/Partials/Page/Title.fluid.html
Resources/Public/JavaScript/ESM/rte_ckeditor/classes-plugin.js
Resources/Public/JavaScript/ESM/rte_ckeditor/div-plugin.js   (neu)
Classes/Command/CustomScss.php
Classes/Controller/AbstractController.php
Configuration/Sets/T3sbootstrap/settings.definitions.yaml
Configuration/Sets/T3sbootstrap/setup.typoscript
Resources/Private/Language/de.locallang.xlf
Resources/Private/Language/locallang.xlf
```

### Geändert — der Datensatz ist die Quelle des eigenen SCSS

Das Site-Setting **`bootstrap.cdn.keepVariables` ist entfallen.** Es hat sein Versprechen
ohnehin nicht gehalten: `OutsourcedFiles::writeOutsourcedFiles()` hat die Datei beim
Speichern im Backend immer aus dem Datensatz überschrieben, die Einstellung wirkte nur
gegen den Scheduler-Task. Sie hielt die Datei also nur dann, wenn beide Felder im
Datensatz leer blieben — und genau dann lag der Inhalt ausschließlich in `typo3temp/`,
das bei jedem Update geleert wird. Die Einstellung erzeugte die Lücke, die sie schließen
sollte. In v6 gibt es sie bereits nicht mehr.

Ab jetzt gilt durchgängig: **der Konfigurations-Datensatz ist die Quelle, die Datei ist
abgeleitet.** Damit greift beides, was es dafür schon gibt — *Konfiguration übertragen*
(der JSON-Export enthält `custom_scss` und `custom_variables_scss`) und die
Datensatz-Historie von TYPO3 mit Diff und Undo. Beide können eine Datei nicht sehen.

**`t3sbootstrap:customScss` überschreibt vorhandenes SCSS nicht mehr.** Bis 5.3.56 hat das
Kommando den Inhalt bei jedem Lauf auf das Bootswatch-Theme bzw. den Vorgabe-Kommentar
zurückgesetzt — dafür waren die Zeitstempel-Kopien `_<zeit>-custom-<pid>.scss` neben der
Datei da. Jetzt:

| Lage | Verhalten |
|---|---|
| Datensatz hat Inhalt | Datei wird daraus geschrieben, Inhalt bleibt |
| Datensatz leer, Datei vorhanden | Datei wird **einmalig in den Datensatz übernommen** (Altbestand aus `keepVariables = 1`) |
| beides leer | Initialisierung aus Bootswatch oder Vorgabe-Kommentar, wie bisher |

Wer das Bootswatch-Theme neu ziehen will, leert das Feld im Backend und lässt das
Kommando laufen — explizit statt als stiller Nebeneffekt.

Die Zeitstempel-Kopien entfallen ersatzlos. Der Hinweistext bei *Konfiguration
übertragen* nennt jetzt das eigene SCSS und die Datensatz-Historie.

**Zu tun beim Update:** Nichts, wenn `keepVariables` auf `0` stand (Standard). Stand es auf
`1`, einmal `t3sbootstrap:customScss <Rootseiten-ID>` laufen lassen, **bevor** der
Konfigurations-Datensatz gespeichert wird — dann wandert die Datei in den Datensatz.
Danach in der Site-Konfiguration prüfen, ob die Einstellung dort noch gesetzt ist; sie
wird ignoriert.

### Neu — Hinweis, wenn die Bootstrap-Quellen fehlen

`typo3temp/` ist im Core ausdrücklich als jederzeit löschbar deklariert, und Updates,
Deployments und Cache-Flushes nutzen das. Die abgeleiteten Dateien schreibt die
Middleware `EnsureGeneratedFiles` danach neu — die **heruntergeladenen** nicht. Die
müssen von außerhalb geholt werden: Der Webserver braucht dafür einen ausgehenden
Internetzugang zu `github.com` (Bootstrap-Quellen), `cdn.jsdelivr.net`,
`cdnjs.cloudflare.com`, `unpkg.com`, `code.jquery.com` und, bei lokal gehosteten
Google Fonts, `gwfh.mranftl.com`. Ein Seitenaufruf darf auf solche Downloads nicht
warten — deshalb holt die Extension sie nicht von allein, sondern nur, wenn eines der
beiden Kommandos läuft.

Bisher hat das Backend-Modul davon nur den einen Fall gemeldet: fehlende CDN-Assets
(`T3SB-CSS/bootstrap.min.css`). Der zweite, lautere blieb stumm — die entpackten
Bootstrap-Quellen unter `T3SB-Bootstrap/Bootstrap/scss/`. Fehlen die bei aktiviertem
SCSS, scheitert nicht nur die Darstellung: der `@import` des Compilers läuft ins Leere
und wirft im PageRenderer-Hook.

Neue Meldung im Modul mit dem Kommando, das es behebt:

```
typo3 t3sbootstrap:customScss <Rootseiten-ID>
```

Der Abgleich ist ein `is_file()` und läuft nur dort, wo ohnehin die anderen Hinweise
zusammengestellt werden — nicht im Frontend.

Zu bedenken bleibt der Fall `bootstrap.cdn.keepVariables = 1`: dann sind
`custom-variables-<pid>.scss` und `custom-<pid>.scss` auf der Platte die Quelle und
stehen in keiner Datenbank. Nach einem geleerten `typo3temp/` sind sie weg, und auch
ein erneuter Lauf des Kommandos holt sie nicht zurück — der Zweig, der die Dateien neu
anlegt, greift nur bei `keepVariables === false`.

### Neu — Werkzeug „Div" in der Toolbar

General HTML Support hält ein `<div>` zwar im Markup, macht daraus aber kein
Widget: kein Auswahlrahmen, nichts, woran ein Toolbar-Eintrag ansetzen könnte —
Klassen ließen sich nur in der Quelltextansicht eintragen. Das war seit dem
Wechsel von CKEditor 4 auf 5 so und ist der Grund, warum ein einfacher
Container-`div` im Editor praktisch unbenutzbar war.

Das neue Werkzeug führt `div` als eigenes Modellelement `bsDiv` und zeichnet es
als editierbares Widget aus. Einfügen umschließt die markierten Blöcke, wenn sie
denselben Elternknoten haben, sonst entsteht ein leeres `div` mit einem Absatz;
„Div auflösen" nimmt die Hülle weg und behält den Inhalt. Verschachtelung geht
zwei Ebenen tief. Im Backend markiert eine graue Umrandung das Element, in der
Ecke stehen seine Klassen — im Frontend ist davon nichts zu sehen.

Die Klassen setzt das vorhandene Werkzeug **Klassen**, das dafür eine dritte
Gruppe `div` bekommen hat. Konfiguriert wird sie wie die beiden anderen über
`t3sbClassPicker` in der RTE-YAML.

**Was sich an bestehenden Inhalten ändert:** Das Werkzeug beansprucht beim
Einlesen jedes `div`, das keinem anderen Werkzeug gehört — alles außer `alert`,
`row` und `col-*`. Ein Text mit solchen `div` zeigt sie nach dem Update also als
Widget statt als unsichtbaren Block. Am gespeicherten Markup ändert das nichts:
Klassen, `id`, `style` und `data-*` werden im Modell mitgeführt und unverändert
zurückgeschrieben. Das ist nötig, weil General HTML Support für ein beanspruchtes
Element nichts mehr aufhebt — ein inline gesetztes `column-count` ginge sonst beim
ersten Speichern verloren.

Abschaltbar über `rteDiv` in der Extension-Konfiguration unter *RTE*, pro
Seitenbaum über `RTE.t3sbootstrap.features`. Angeregt durch einen
Feature-Request zum Spalten-Werkzeug.

`FeatureToggles` nimmt für dieses eine Werkzeug auch das Modul aus
`importModules` — bisher entfernte der Schalter nur Toolbar-Einträge, und die
Plugins blieben bewusst geladen, damit vorhandenes Markup bedienbar bleibt. Hier
wäre das falsch herum: Das Plugin beansprucht jedes fremde `div` beim Einlesen
und rahmt es im Editor ein. Ohne den Knopf ließe sich dieser Rahmen nicht mehr
abstellen. Ausgeschaltet wird das Plugin deshalb gar nicht erst geladen — genau
das stellt den Zustand von vorher wieder her. Neuer optionaler Schlüssel
`'module'` in `FEATURES`, gesetzt nur bei `div`; alle anderen Werkzeuge bleiben
unberührt geladen.

### Neu — Navigationstitel als Seitentitel (h1)

Die `h1` nahm bisher ausnahmslos den Seitentitel. Lange, für die Suche
geschriebene Titel stehen damit auch über der Seite, obwohl im Menü die kurze
Fassung steht. Der Konfigurations-Datensatz hat unter *Page title (h1)* jetzt
den Schalter **Navigationstitel verwenden**: Ist er an, nimmt die `h1` das
Seitenfeld `nav_title`.

Seiten ohne Navigationstitel behalten ihren Seitentitel — eine Option darf keine
leere Überschrift erzeugen. Der Schalter ist ab Werk aus, bestehende Seiten
ändern sich also nicht.

**ACHTUNG, neues DB-Feld:** `page_titlenavtitle` in
`tx_t3sbootstrap_domain_model_config`. Nach dem Update die
**Datenbankanalyse** ausführen (Install-Tool → *Analyze Database Structure*
bzw. `vendor/bin/typo3 extension:setup`) und den **Konfigurations-Datensatz
einmal speichern** — erst dabei wird die neue Konstante geschrieben.

### Behoben — priorisiertes Inline-JavaScript lief zweimal

Gemeldet als [Issue #532](https://github.com/t3solution/t3sbootstrap/issues/532).
Registriert eine Extension ihr Inline-JavaScript mit `priority` — Cookie-Consent-
Lösungen tun das regelmäßig, weil ihr Code vor allem anderen laufen muss —, stand
es anschließend zweimal auf der Seite: einmal inline im HTML und ein zweites Mal
in der von `IsInline` erzeugten Datei unter `typo3temp/assets/`. Bei `var` fällt
das nicht auf, bei einem globalen `let`, `const` oder `class` wirft der zweite
Durchlauf einen Redeclaration-Error — und der beendet die **gesamte** erzeugte
Datei, nicht nur die doppelte Stelle. Sichtbar wurde das als Seite, die nie
fertig lädt, weil der Preloader stehen bleibt.

Die Ursache steckte in einem fehlenden Argument. `PageRenderer` rendert erst das
priorisierte Inline-JS ins HTML und ruft erst danach das Ereignis für das
nicht-priorisierte auf; gerendert wird dabei nur gelesen, der Collector behält
seine Einträge. `getInlineJavaScripts()` ohne Argument filtert nicht nach
Priorität und lieferte deshalb auch die bereits ausgegebenen Skripte. Das
`removeInlineJavaScript()` danach kam zu spät. Die Schleife liest jetzt
`getInlineJavaScripts(false)`.

Priorisiertes Inline-JavaScript bleibt damit inline — wofür `priority` da ist.
Die eigenen Assets der Extension sind nicht betroffen, sie werden ohne Priorität
registriert. Wer bisher mit `disableInlineJs = 1` ausgewichen ist, kann den
Schalter wieder zurücknehmen. **Dank an den Melder**

---

## 5.3.56 — Klassen im RTE, Vererbung des Backend-Layouts

Betrifft die folgenden Dateien:

```
CHANGELOG.md
composer.json
ext_conf_template.txt
ext_emconf.php
releaseNote.pdf
Classes/Backend/EventListener/RTE/FeatureToggles.php
Configuration/RTE/Default.yaml
Configuration/TSConfig/Page.tsconfig
Resources/Public/JavaScript/ESM/rte_ckeditor/classes-plugin.js   (neu)
```

### Neu — Werkzeug „Klassen" in der Toolbar

Das Spalten-Werkzeug hebt seit jeher jede Klasse auf, die es nicht selbst setzt,
und schreibt sie unverändert zurück — eintragen ließ sich eine aber nur in der
Quelltextansicht. Das neue Werkzeug ist der Weg dorthin: ein Dropdown hinter
`Spalten`, zwei Gruppen für die Zeile und die einzelne Spalte, jeder Eintrag ein
Schalter. Geschrieben wird in dasselbe Modellattribut `extraClasses`; es entsteht
kein neues Element und kein zusätzliches Markup.

Außerhalb einer Spalten-Zeile ist der Knopf aus, der Tooltip sagt warum und nennt
sonst die gesetzten Klassen. Das Panel bleibt nach einem Schalter offen, weil
mehrere Klassen fast immer zusammen gesetzt werden. Einträge mit demselben
`exclusive`-Schlüssel ersetzen sich gegenseitig, so verdrängt `g-0` ein gesetztes
`g-3`. Die Breitenklassen stehen nicht zur Wahl und sind nicht entfernbar.

Die Auswahl steht als `t3sbClassPicker` in der RTE-YAML, nach `row` und `col`
getrennt, und ist bewusst eine Map und keine Liste: TYPO3 führt importierte YAML
mit `ArrayUtility::replaceAndAppendScalarValuesRecursive()` zusammen, hängt Listen
also an und ersetzt nur Schlüssel. Ein Sitepackage ändert damit einen einzelnen
Eintrag, entfernt ihn mit `null` oder ergänzt eigene. Ein Eintrag darf mehrere
Klassen tragen; sie werden gemeinsam gesetzt und gemeinsam entfernt.

Abschalten wie jedes andere T3SB-Werkzeug im RTE: Schalter `rteClasses` in der
Extension-Konfiguration unter *RTE*, pro Seitenbaum über
`RTE.t3sbootstrap.features` übersteuerbar. Das nimmt den Knopf aus der Toolbar
und die Liste aus der Editor-Konfiguration; bereits gesetzte Klassen bleiben im
Markup und werden weiterhin unverändert zurückgeschrieben.

Keine Migration nötig; zum neuen Datenbankfeld siehe den Abschnitt darunter.

### Behoben — „Backend-Layout (für Unterseiten)" wurde nicht vererbt

Wer auf einer Seite unter *Erscheinungsbild* ein **Backend-Layout für Unterseiten**
wählte, sah davon auf einer neu angelegten Unterseite nichts: Die stand weiterhin
auf „1 Spalte". Schuld war ein Vorgabewert im Page-TSconfig der Extension,
`TCAdefaults.pages.backend_layout = pagets__OneCol`. Er schrieb das Layout in das
**eigene** Feld jeder neuen Seite, und die Vererbung greift nur, solange dieses Feld
leer ist — im Backend löst `BackendLayoutView` erst das eigene Feld auf und steigt
nur bei leerem Wert die Rootline hoch, im Frontend überschreibt
`override.field = backend_layout` den geslideten Wert aus
`backend_layout_next_level`. Die Einstellung war also nicht kaputt, sie kam nie zum
Zug. Der Vorgabewert ist ersatzlos entfernt; ohne gesetztes Layout gilt weiterhin
`OneCol`.

**Bestehende Seiten ändern sich nicht:** bei ihnen steht `pagets__OneCol` real in
der Datenbank. Ein Upgrade-Wizard wäre nicht möglich, weil sich ein bewusst
gewähltes „1 Spalte" nicht von einem vorgegebenen unterscheiden lässt — wer die
Vererbung dort will, leert das Feld auf den betroffenen Seiten. **Dank an den
Melder**

---

## 5.3.55 — Inhalt von 5.3.54 unter neuer Nummer

Betrifft die folgenden Dateien:

```
CHANGELOG.md
composer.json
ext_emconf.php
releaseNote.pdf
```

### Behoben — 5.3.54 war über Composer nicht installierbar

Der Tag `v5.3.54` wurde nach der Veröffentlichung auf den fertigen Stand
umgehängt. Packagist hatte zu diesem Zeitpunkt den vorherigen Commit bereits
registriert und weist Änderungen an veröffentlichten stabilen Versionen ab.
Composer-Installationen von `5.3.54` erhielten deshalb den Code von 5.3.53.

Der vollständige Inhalt von 5.3.54 erscheint daher unter dieser Nummer. Wer
`5.3.54` per Composer geladen hat, aktualisiert auf `5.3.55`; am Code selbst
ändert sich gegenüber 5.3.54 nichts.

---

## 5.3.54 — Seitenweise abschalten, Einzug, senkrechte Überschrift

Betrifft die folgenden Dateien:

```
.gitignore   (neu)
composer.json
ext_conf_template.txt
ext_emconf.php
ext_tables.sql
Classes/Backend/EventListener/PageInfo.php
Classes/Backend/EventListener/RTE/FeatureToggles.php
Classes/Backend/EventListener/TCA/TcaCompilation.php
Classes/Backend/Form/DisplayCondition/SectionCondition.php   (neu)
Classes/Backend/Hooks/OutsourcedFiles.php
Classes/DataProcessing/BootstrapProcessor.php
Classes/DataProcessing/ConfigProcessor.php
Classes/ExpressionLanguage/T3sbConditionFunctionsProvider.php
Classes/Helper/ClassHelper.php
Classes/Helper/DefaultHelper.php
Classes/Updates/RteColorSettingUpgradeWizard.php   (neu)
Classes/UserFunction/TcaMatcher.php
Classes/Wrapper/BackgroundWrapper.php
Configuration/FlexForms/Container/BackgroundWrapper.xml
Configuration/RTE/Default.yaml
Configuration/Sets/T3sbootstrap/constants.typoscript
Configuration/Sets/T3sbootstrapVersion/settings.definitions.yaml
Configuration/TCA/Overrides/pages.php
Configuration/TCA/Overrides/tt_content_newCType.php
readMe.md
Resources/Private/Extensions/ke_search/Configuration/TypoScript/setup.typoscript
Resources/Private/Language/de.locallang.xlf
Resources/Private/Language/de.locallang_be.xlf
Resources/Private/Language/de.locallang_db.xlf
Resources/Private/Language/locallang.xlf
Resources/Private/Language/locallang_db.xlf
Resources/Private/Backend/ContainerPreview/.../four_columns/Preview.fluid.html
Resources/Private/Backend/ContainerPreview/.../toast_container/Preview.fluid.html
Resources/Private/Backend/ContainerPreview/.../two_columns/Preview.fluid.html
Resources/Private/Layouts/Content/Default.fluid.html
Resources/Private/Templates/Container/Default.fluid.html   (entfernt)
Resources/Private/Partials/Content/Field.fluid.html
Resources/Private/Partials/Content/Header/All.fluid.html
Resources/Private/Partials/Content/Header/Header.fluid.html
Resources/Private/Partials/Content/Header/SubHeader.fluid.html
Resources/Private/Partials/Content/Media/Carousel.fluid.html
Resources/Private/Partials/Content/Media/CopyrightNote.fluid.html   (neu)
Resources/Private/Partials/Content/Swiper/CustomOne.fluid.html
Resources/Private/Partials/Content/Swiper/CustomTwo.fluid.html
Resources/Private/Partials/Content/Swiper/Default.fluid.html
Resources/Private/Partials/Page/Jumbotron.fluid.html
Resources/Private/Partials/Page/Meta.fluid.html
Resources/Private/Partials/Page/Navbar/Assets.fluid.html
Resources/Private/Partials/Page/Title.fluid.html
Resources/Private/Templates/Content/Carousel.fluid.html
Resources/Private/Templates/Main.fluid.html
Resources/Public/Backend/Style/bestyles.css
Resources/Public/Backend/Style/rte.css
Resources/Public/JavaScript/ESM/rte_ckeditor/color-plugin.js   (neu)
Resources/Public/JavaScript/ESM/rte_ckeditor/table-base-plugin.js   (neu)
Resources/Public/Styles/t3sbootstrap.css
```

> Die `readMe.md` führt keine „What's new"-Abschnitte mehr: Was eine Version gebracht
> hat, steht in dieser Datei und in den Release-Notes, und an drei Orten driftet es
> auseinander.

> **Nach dem Update: Datenbankanalyse ausführen und Cache leeren.**
> `ext_tables.sql` bringt sieben neue Spalten in `pages` und zwei in `tt_content`
> mit. Ohne die Analyse bleiben der neue Reiter und die neuen Felder leer. Die TCA,
> die Sprachdateien und die kompilierten Fluid-Templates liegen im Cache.
>
> Einzug und senkrechte Überschrift sind beide **standardmäßig aus** — die Schalter
> `contentIndent` und `headerVertical` stehen in der Extension-Konfiguration.

### Neu — Reiter „T3SB" in den Seiteneigenschaften

Navbar, Meta-Zeile, Brotkrumen, Seitentitel, Jumbotron und Footer lassen sich
jetzt auf einer einzelnen Seite abschalten, ohne die Konfiguration der ganzen
Site anzufassen. Sechs Häkchen in einem eigenen Reiter:

```
tx_t3sbootstrap_navbar_disable      tx_t3sbootstrap_jumbotron_disable
tx_t3sbootstrap_meta_disable        tx_t3sbootstrap_pagetitle_disable
tx_t3sbootstrap_breadcrumb_disable  tx_t3sbootstrap_footer_disable
```

Der Reiter ist **standardmäßig aus**. Er erscheint erst, wenn in der
Extension-Konfiguration `pageOptOut` eingeschaltet wird — und ein einzelnes
Häkchen zeigt sich nur, solange der zugehörige Bereich im
T3SB-Konfigurations-Datensatz überhaupt aktiv ist. Wer die Navbar site-weit
abgeschaltet hat, bekommt dafür kein Häkchen zu sehen.

`ConfigProcessor::applyPageOptOut()` setzt die betroffenen Werte auf genau das,
was der Konfigurations-Datensatz speichern würde — Leerstring bei Auswahlfeldern,
`0` bei Häkchen —, und zwar bevor irgendein Bereich berechnet wird. Damit braucht
kein Template eine zweite Prüfung. Einzige Ausnahme ist die Meta-Zeile: sie liest
`settings.config.metaEnable` direkt aus dem TypoScript, deshalb bekommt sie einen
eigenen Schlüssel `config.pageOptOut.meta`.

Wird `pageOptOut` wieder ausgeschaltet, verschwindet nur der Reiter. Gespeicherte
Häkchen bleiben wirkungslos liegen, bis er wieder eingeschaltet wird.

Der Reiter hängt sich erst nach der TCA-Kompilierung an
(`TcaCompilation::addPageOptOutTab()`). `addToAllTCAtypes()` in den
TCA-Overrides erreicht nur die Seitentypen, die in diesem Moment schon
existieren; eine Extension, die später einen eigenen Typ mit vollständigem
`showitem` definiert, wirft den Reiter wieder hinaus. Nach der Kompilierung sind
alle Typen bekannt, und nichts überschreibt ihn mehr.

Seitentypen ohne eigene Ausgabe bleiben außen vor — Verweis (3), Shortcut (4),
Trenner (199), Ordner (254) und Papierkorb (255). Ein Häkchen zum Verbergen der
Navbar hätte dort keinen Sinn.

### Neu — Textfarben als eigenes Dropdown im RTE

Die sechs Bootstrap-Textfarben standen bisher zwölfmal in der Styles-Auswahl: einmal
als `Text Color *` für die Markierung, einmal als `Block Color *` für den Absatz.
Sie haben jetzt ein eigenes Werkzeug in der Toolbar, so wie die Badges seit 5.3.51.
Die Styles-Auswahl schrumpft dadurch von 41 auf 29 Einträge.

Das Dropdown führt beide Gruppen, getrennt durch einen Strich: oben `Text Primary`
bis `Text Warning` für die Markierung, darunter `Block Primary` bis `Block Warning`
für jeden berührten Absatz. `No color` räumt beides ab. Jede Zeile trägt einen
Farbpunkt — rund für die Markierung, eckig für den Absatz —, gespeist aus
`var(--bs-primary)` mit den Bootstrap-Werten als Rückfall.

Das Markup ist Zeichen für Zeichen dasselbe wie vorher, `<span class="text-primary">`
und `<p class="text-primary">`. Bestehende Inhalte brauchen deshalb keine Migration:
Sie werden beim Öffnen erkannt, lassen sich über das Dropdown ändern und gehen
unverändert zurück.

Für die Absätze steht dort ein eigener Downcast-Konverter statt
`attributeToAttribute`. Letzteres hätte beim Wechsel der Farbe die alte
`text-*`-Klasse am Absatz stehen lassen, weil es Klassen anfügt statt sie zu tauschen.

Die Einstellung heißt jetzt `rteColor` statt `rteStyleColors`, und der
`RteColorSettingUpgradeWizard` zieht einen gespeicherten Altwert um. Wer die Farben
abgeschaltet hatte, behält sie abgeschaltet — auch ohne den Wizard, solange der alte
Schlüssel in der Konfiguration steht.

### Neu — Textfarben sind im Editor jetzt auch zu sehen

`rte.css` bekommt die sechs Farbregeln. Bootstrap wird nicht in den Editor geladen,
deshalb blieb eine gesetzte Textfarbe dort bisher schwarz — man sah erst im Frontend,
was man getan hatte. Das galt schon für die alten Styles-Einträge.

### Neu — Einzug für die Inhaltselemente einer Seite

Eine Seite kann ihre Inhaltselemente einrücken, gemessen in Rasterspalten von 1 bis 6.
Das Feld steht im Reiter „T3SB" der Seiteneigenschaften, der Einzug greift ab dem
Breakpoint `lg` und nur im einspaltigen Backend-Layout — darunter und in mehrspaltigen
Layouts bleibt alles, wie es war.

Unterseiten erben den Wert, bis eine von ihnen einen eigenen setzt. Dafür läuft
`BootstrapProcessor::resolveContentIndent()` die Rootline von der aktuellen Seite nach
oben und nimmt den ersten gefüllten Wert. Leer heißt erben, `0` heißt ausdrücklich
keiner — damit lässt sich ein geerbter Einzug auf einem Zweig gezielt wieder abschalten.

Wer das nicht will, schaltet `contentIndentInherit` aus: Dann zählt allein die Seite,
auf der der Wert steht, und Unterseiten bekommen nichts. Die Auswahlliste verliert dabei
den Eintrag „Von der übergeordneten Seite erben" — es gibt nichts mehr zu erben —, und
der leere Wert heißt dort schlicht „Kein Einzug". Eine gespeicherte `0` bedeutet
dasselbe, der Schalter lässt sich also hin und her stellen, ohne dass ein Wert umgesetzt
werden muss.

Ein einzelnes Inhaltselement kann sich im Reiter „Erscheinungsbild" über
`tx_t3sbootstrap_no_indent` ausnehmen. Vier Element-Typen sind ohnehin ausgenommen,
weil sie über die ganze Breite gehören: Hintergrund- und Parallax-Wrapper sowie
Carousel- und Swiper-Container. Die übrigen Wrapper rücken mit ein.

Die Klasse `t3sb-indent-1` bis `t3sb-indent-6` sitzt an dem Element, das die ID trägt,
damit die Überschrift über dem Block mit umzieht. Bei einem Container druckt das Layout
sie als eigenes Attribut neben die ID, bei einer Button-Gruppe am Gruppen-Element —
sonst hängt sie an den übrigen Klassen des Elements.

Der Schalter heißt `contentIndent` und ist aus; `contentIndentInherit` steuert die
Vererbung und ist an. Den Einzug abzuschalten versteckt nur die Felder; gespeicherte
Werte bleiben stehen.

### Neu — Überschrift senkrecht ausgeben

Der Überschriftenblock eines Inhaltselements — Überschrift, Unterzeile und Überzeile —
lässt sich um 90 Grad drehen, nach oben oder nach unten gelesen. Das Feld „Vertical
header" steht im Reiter „Kopfzeilen", die Drehung gilt ab `lg`; darunter steht der Text
wieder normal.

`writing-mode: vertical-rl` erledigt die Drehung, `transform: rotate(180deg)` die
Leserichtung nach oben. Liegt die Überschrift über „Header inside" **im**
Hintergrund-Wrapper, wird sie dort senkrecht mittig gesetzt: `position: absolute` mit
`top: 50%` und einem Ausgleich über `translateY(-50%)`. Damit der Wrapper dafür der
Bezugsrahmen ist, setzt `BackgroundWrapper` in genau diesem Fall `position-relative` —
ohne einen positionierten Vorfahren landete die Überschrift im nächsten Element.

Das Feld hängt am Hintergrund-Wrapper mit „Header inside", und zwar in beide
Richtungen: Es erscheint im Formular nur dort — `TcaMatcher::headerInside()` als
`displayCond` — und gerendert wird die Drehung auch nur dort. Ohne Wrapper gäbe es
nichts, worin der herausgelöste Block zentriert werden könnte; ein Feld, das sichtbar
ist und nichts bewirkt, wäre die schlechtere Hälfte.

Die Bedingung liest den Wert aus dem Datensatz, den FormEngine übergibt, nicht aus der
Datenbank: `headerInside` hat jetzt `onChange = reload`, und dieser Neuaufbau trägt die
aktuellen Formularwerte, ohne zu speichern — das Häkchen wirkt damit sofort. Die
Datenbank bleibt der Rückfall für die Fälle, in denen das Feld noch nicht aufbereitet
vorliegt.

Der Schalter heißt `headerVertical` und ist aus. Ihn abzuschalten versteckt nur das
Feld; ein gespeicherter Wert wirkt wieder, sobald „Header inside" erneut an ist.

### Behoben — kein Backend-Layout im Workspace

Auf einer Seite mit Versionsdatensatz fehlte das Backend-Layout; auf einer
Root-Seite war die Spaltenaufteilung damit komplett weg.

FormEngine bearbeitet im Workspace den Versionsdatensatz und reicht genau dessen
`uid` an die Conditions weiter: `DatabaseEditRow` liest ihn über seine eigene uid,
ohne Workspace-Overlay, und `BackendLayoutView::determinePageId()` gibt diese uid
durch. Der Konfigurations-Datensatz hängt aber an der **Live**-Seite und hat nie
eine eigene Version — die Tabelle ist nicht workspace-fähig. Die Abfrage mit der
Versions-uid fand deshalb nichts, jedes `colPosList()` lieferte `false`.

Auf Unterseiten fiel es weniger auf, weil die Suche über die Rootline eine
Elternseite findet. Auf einer Root-Seite sitzt über dem Versionsdatensatz nur
uid 0, und es gibt nichts mehr aufzufangen.

Dieselbe Stolperstelle im Info-Block des Seitenmoduls: `PageInfo` lief die Rootline
über `RootlineUtility` ab, und die scheitert an einer Seite, die es nur im Workspace
gibt. Dort steht jetzt `BackendUtility::BEgetRootLine()`, das den Workspace kennt.

`resolveLivePageId()` nimmt jetzt `t3ver_oid`, sobald einer gesetzt ist. Die
Rootline-Suche wurde bei der Gelegenheit vereinfacht und in
`getParentPageIds()` ausgelagert.

### Behoben — Seitentitel lief randlos, wenn der Jumbotron keinen Container hat

`Jumbotron.fluid.html` setzte `pageTitleSkipContainer` unbesehen. Der Gedanke
dahinter war richtig: Der Jumbotron bringt normalerweise seinen eigenen Container
mit, ein zweiter darin wäre doppelte Polsterung und eine zweite Breitenbegrenzung.

Nur gilt das nicht immer. Ist für den Jumbotron kein Container eingestellt, hat er
auch keinen — und der Seitentitel lief dann über die volle Fensterbreite, während
alles andere eingerückt stand. Die Variable wird jetzt nur noch gesetzt, wenn
`{jumbotronContainer}` tatsächlich belegt ist.

### Behoben — zwei veraltete Integrity-Hashes im CDN-Betrieb

`bootstrap.cdn.bootstrapCssIntegrity` und `…JsIntegrity` standen in
`constants.typoscript` auf den Hashes einer älteren Bootstrap-Fassung, während
`settings.definitions.yaml` die richtigen führte. Beide Orte sind redundant: Wer
das Set „OTHER SETTINGS" nicht einbindet, bekommt die Konstanten — und damit zwei
falsche Hashes. Der Browser verweigert dann Bootstrap-CSS und -JS komplett, mit
einer SRI-Meldung in der Konsole als einzigem Hinweis.

Beide Werte sind gegen `bootstrap-5.3.8.tgz` nachgerechnet und angeglichen. Der
Bundle-Hash war bereits korrekt.

Vier weitere Werte standen an beiden Orten verschieden und sind auf den Stand der
Site-Settings gebracht: `cdn.swiper` (11 → 12), `image.maxWidthToast` (20 → 40),
`image.minimumWidth` (true → 0) und `backToTopTitle` („to tops" → „to top").

Zwei CDN-Versionen sind bei der Gelegenheit nachgezogen: `cdn.baguetteBox`
(1.11.1 → 1.13.0) und `cdn.glightbox` (3.2.0 → 3.3.1). Beide Pfade sind gegen das
jeweilige Paket geprüft — cdnjs liefert `baguetteBox.min.js` unter der neuen
Versionsnummer, und GLightbox behält `dist/css/` und `dist/js/`.

Die Beschreibungen von `cdn.jarallax` und `cdn.swiper` behaupteten, der gepinnte
Major sei zugleich der neueste. Das stimmt bei beiden nicht mehr — Jarallax steht
bei 3.x, Swiper bei 14.x. Sie sagen jetzt, was der Pin tut, ohne eine Zahl zu
nennen, die beim nächsten Release wieder falsch ist.

`cdn.glightbox` hat außerdem eine Beschreibung bekommen, weil der Wert leicht
überschätzt wird: Er wirkt nur im Kommando `t3sbootstrap:cdnToLocal`. Das
CDN-Markup lädt GLightbox ohne Versionsangabe, also immer die neueste Fassung.

### Behoben — Dropdown-Animation blieb dauerhaft aus

Slide-In und Fade wurden ignoriert; das Dropdown bekam statt `dd-animate-1`
die Klasse `removed-animate-1`.

Die Umbenennung ist gewollt — unterhalb des Navbar-Breakpoints soll keine
Animation laufen. Sie griff nur immer. Fehlt im Body das Attribut
`data-navbar-breakpointWidth`, fällt `MainAssets.fluid.html` auf `99999` zurück.
Für das Offcanvas ist das die sichere Annahme, für die Animation die falsche:
`vw < 99999` stimmt auf jedem Bildschirm.

Zwei Stellen sind nachgezogen. `OutsourcedFiles::resolveBreakpointWidth()` greift
jetzt auf die Bootstrap-Standardbreiten zurück, wenn die Site-Settings keine
liefern — das ist der Fall, sobald das Set „OTHER SETTINGS" fehlt, denn dort sind
sie definiert. Und `t3sbDropdownAnimate()` liest einen Breakpoint, den kein
Bildschirm erreicht, als „kein Breakpoint" statt als „immer mobil".

### Behoben — fehlendes Backend-Layout-Partial riss die ganze Seite ab

Ein Backend-Layout ohne passendes Partial unter `Partials/BackendLayouts/` warf
eine `InvalidPartialException` und nahm die komplette Seite mit — ein weißer
Bildschirm wegen eines falschen Werts in `pages.backend_layout`.

Das traf jedes selbstgebaute Layout ohne eigenes Partial, und es traf die
`_Extra`-Schlüssel älterer Installationen, bei denen der
`BackendlayoutUpgradeWizard` nie gelaufen war. `Main.fluid.html` fällt jetzt auf
`OneCol` zurück, statt abzubrechen.

### Behoben — „Gallery columns" stand bei jedem Inhaltselement

`tx_t3sbootstrap_inTextImgColumns` hatte als einziges Feld der Palette
„T3SB Image Settings" keine `displayCond`. Bei Elementen ohne Bilder fielen die
übrigen Felder weg, und übrig blieb ein nackter Kasten unter „Extended" — an
einer Stelle, an der das Feld ohnehin wirkungslos ist.

Es erscheint jetzt nur noch bei den sechs Bild-CTypes. Beschriftung und
Beschreibung kommen aus der Sprachdatei statt hartkodiert aus der TCA und heißen
jetzt „Breite des Bildblocks (Spalten)". Der alte Name legte eine Verwandtschaft
zu „Number of Columns" (`imagecols`) nahe, die es nicht gibt: Das Feld bestimmt
die Breite des umflossenen Bildblocks in Rasterspalten und wirkt ausschließlich
bei den Ausrichtungen „im Text, rechts" und „im Text, links".

### Behoben — fünf Beschriftungen blieben leer

`f:translate` gibt für einen Schlüssel, den es nicht gibt, den Leerstring aus — man
sieht also nichts und bekommt auch keinen Hinweis. Fünf Stellen traf das:

| Stelle | war | ist |
|---|---|---|
| Carousel, Link unter dem Text | `locallang.xlf:read-more` fehlte | *Read more* / *Weiterlesen* |
| Suchfeld, Platzhalter | `locallang.xlf:form.search` fehlte | *Search term* / *Suchbegriff* |
| Suchfeld, Schaltfläche | `locallang.xlf:form.submit` fehlte | *Search* / *Suchen* |
| Container-Vorschau, 2 und 4 Spalten | griff auf `flexform.cw.equalWidth` | greift auf `flexform.equalWidth` |
| Toast-Vorschau, Platzierung | suchte in `locallang_be.xlf` | sucht in `locallang_db.xlf` |

Die unteren beiden waren keine fehlenden Texte, sondern falsche Referenzen — die
Schlüssel gab es längst, nur unter anderem Namen beziehungsweise in der anderen Datei.

Dazu zwei Einträge, die nur auf Englisch vorlagen: *Expanded Content Top* und
*Background Images*. Beide Sprachdateien tragen jetzt dieselben 841 Schlüssel.

### Behoben — Meta-Zeile blieb leer, sobald nur Text hinterlegt war

Gemeldet für 5.3.53: Ist `meta_value` leer und `meta_text` gefüllt, erschien die
Meta-Zeile nicht. Die Bedingung in `Main.fluid.html`

```html
<f:if condition="{metaNavigation} || {config.meta.text}">
```

konnte nie wahr werden, weil **beide** Werte fehlten: `metaNavigation` erzeugt der
Menü-Prozessor nur aus `meta_value`, und `config.meta` wurde im `ConfigProcessor`
überhaupt nicht gebaut. Im `f:debug` tauchte deshalb keiner der beiden auf.

Der Schaden reichte weiter als der Bericht: `Partials/Page/Meta` liest jeden seiner
Werte aus `config.meta`. Auch mit gefülltem `meta_value` kam dort nichts an —
`{config.meta.container}` war leer, blieb damit ungleich `none` und druckte
`<div class=" d-flex justify-content-">` um die Zeile.

`ConfigProcessor::processMeta()` baut den Block jetzt. `meta_enable` trägt dabei die
Ausrichtung, so wie `navbar_enable` das Farbschema trägt — leer heißt aus, sonst
`start`, `end` oder `scroller`. Ein nicht gespeicherter Container wird zu `none`
statt zu einem leeren `class`-Attribut, und die eigene Klasse bekommt ihr führendes
Leerzeichen, weil das Partial sie als `nav-meta{class}` ausgibt.

Eine Falle steckt dabei in den generierten Konstanten: `OutsourcedFiles` schreibt ein
leeres Feld als `0`, in `settings.config` kommt also die Zeichenkette `"0"` an, nicht
`""`. Mit `??` wäre daraus `nav-meta 0` geworden — der Block prüft deshalb mit `?:`.

Der seitenweise Opt-out wirkt unverändert: `applyPageOptOut()` leert `metaEnable`,
bevor der Block gebaut wird.

### Behoben — leeres Markup für Unterzeile und Überschrift

Ein Inhaltselement mit Überschrift, aber ohne Unterzeile bekam trotzdem ein
`<p class="subheader">` — leer. Umgekehrt stand über einem Element, das nur eine
Unterzeile, ein Datum oder eine Überzeile trägt, ein leeres `<h2>`. Am auffälligsten
im Hintergrund-Wrapper, wo der Kopfblock über oder auf dem Bild sitzt.

Gemessen gibt `Partials/Content/Field` bei leerem Feld nicht den Leerstring zurück,
sondern **ein Byte: `\n`**. Fluid entfernt beim Einlesen eines Partials die
umschließenden `<html>`-Tags, behält aber, was dahinter steht — und das ist der
Zeilenumbruch am Dateiende. In Fluid ist eine Zeichenkette aus Leerraum TRUE, also:

```
{subheader}                      -> "\n"   -> f:if TRUE
{subheader -> f:format.trim()}   -> ""     -> f:if FALSE
```

`Header/All` prüft längst mit der getrimmten Fassung, reicht aber die ungetrimmte an
`Header/SubHeader` weiter, und dort stand `<f:if condition="{subheader}">`. Dieselbe
Falle hatte 5.3.52 schon beim Supraheader behoben — der Kommentar in `Content/Field`
warnt vor einem Umbruch *vor* dem `<f:if>`, nicht vor dem am Dateiende.

Beides ist jetzt zu: `Content/Field` endet ohne abschließenden Zeilenumbruch, und die
beiden Partials prüfen auf den getrimmten Wert, damit ein Editor, der den Umbruch
wieder einfügt, nichts kaputt macht. Ausgegeben wird weiter der ungetrimmte Wert —
`f:format.trim` escaped, ein `<br>` in der Überschrift käme sonst als Text heraus.

`Header/Header` hatte zusätzlich gar keine Prüfung: Es druckte das `<hN>` immer,
sobald `Header/All` den Block rendert, und das tut es, sobald *irgendeines* der vier
Felder gefüllt ist. Ein Icon ohne Text zählt dabei als Überschrift und wird weiter
ausgegeben.

### Behoben — kein Copyright-Hinweis in Carousel und Swiper

Ein Bild im Carousel zeigte seinen Copyright-Hinweis nicht; dasselbe Bild als
normales Inhaltselement schon. Im Swiper fehlte er ebenso.

Die Verwechslung liegt nahe, denn `Partials/Content/Media/Carousel.fluid.html`
hatte eine Section „Copyright", und die wurde dort auch gerendert — nur ist
dieses Partial für die Galerie-Variante „Carousel" in Textmedia, Mediaobject und
Card zuständig. Das Inhaltselement „Carousel" im Carousel-Container rendert
`Templates/Content/Carousel.fluid.html`, und dort fehlte die Ausgabe
vollständig: Das Wort „copyright" kam in der Datei nicht vor. In den drei
Swiper-Partials ebenso wenig.

Statt den Block jetzt viermal zu wiederholen, steht er in einem eigenen Partial
`Media/CopyrightNote`. Es erwartet `{file}` und wird von beiden Carousel-Dateien
sowie von `Swiper/Default`, `Swiper/CustomOne` und `Swiper/CustomTwo`
eingebunden — jeweils im `figure` hinter dem Bild und vor einer Bildunterschrift,
derselben Stelle wie bei `Media/Type/Image`. Dort muss der Hinweis stehen, denn
`.img-copyright-default` zieht sich mit einem negativen Margin über die
Unterkante des Bildes und braucht das Bild als vorangehendes Geschwister.

Die Toast-Variante (Extension-Konfiguration `imgCopyright = 2`) bleibt den
Slidern erspart: Ihr Skript hängt an `.image .img-copyright`, und ein geöffneter
Toast würde beim nächsten Slide-Wechsel mitsamt seinem Slide weggeschoben. In
Carousel und Swiper erscheint deshalb immer der eingebettete Hinweis.

Das Galerie-Partial prüfte außerdem allein `tx_t3sbootstrap_copyright`. Ein Bild,
bei dem nur das FAL-Feld `copyright` gefüllt ist, blieb dort ohne Hinweis,
während es als normales Bild einen bekam. Das neue Partial behandelt die zwei
Felder überall gleich — das FAL-Feld gewinnt.

Eine Besonderheit in `Swiper/Default`: Dort liegt das ganze `figure` in einem
`f:link.typolink`. Ein Klick auf den Copyright-Hinweis folgt also dem Bildlink.
Das zu ändern hieße, die Verschachtelung umzubauen; dafür gab es keinen Anlass.

### Behoben — Tabellen im RTE verloren ihre Bootstrap-Klasse

Eine mit „Table Striped" formatierte Tabelle sah nach Öffnen und Speichern wieder
schmucklos aus, und die Styles-Auswahl zeigte den Eintrag nicht mehr als aktiv.
Dasselbe bei „Table Hover" und „Table".

Der Grund steckt in CKEditor selbst. Dessen General-HTML-Support-Integration für
Tabellen verbraucht beim Lesen eines `<table>` zuerst die Klasse `table` und sammelt
erst danach die übrigen ein:

```js
o.consumable.consume(s, { classes: "table" });
n(s, "htmlTableAttributes");
```

Eine verbrauchte Klasse wird nicht mehr aufgenommen. CKEditor darf das, weil sein
eigenes Tabellen-Markup `<figure class="table">` als Hülle benutzt und den Namen
deshalb als intern behandelt — für Bootstrap ist genau diese Klasse aber die tragende.
Der Weg durch den Editor sah also so aus:

```
vorher    <table class="table table-striped">
Modell    htmlTableAttributes = { classes: ['table-striped'] }
nachher   <table class="table-striped">
```

Ohne `.table` greift keine der Bootstrap-Regeln, und `hasAllClasses` findet nicht mehr
beide Klassen des Styles-Eintrags.

Das neue `table-base-plugin.js` hängt einen Upcast-Konverter mit `priority: 'lowest'`
hinter den von CKEditor (`'low'`) und legt die Basisklasse zurück ins Attribut; von
dort schreibt der vorhandene Downcast sie wieder an das `<table>`. Die Styles-Einträge
in `Default.yaml` bleiben unverändert, ein Toolbar-Element kommt nicht hinzu. Erkennt
der Konverter eine `table-*`-Variante ohne Basisklasse, ergänzt er sie ebenfalls —
damit räumen bereits beschädigte Inhalte beim nächsten Speichern sich selbst auf.

### Behoben — „Linie darüber/darunter" wirkte in Wrappern nicht

Die Rahmen-Option einer Seite („Erscheinungsbild" → Rahmen) blieb an einem Wrapper
ohne Wirkung. Beim Hintergrund-Wrapper war die Linie nicht zu sehen, beim
Parallax-Wrapper und beim Swiper-Container fehlte sie ganz.

`Layouts/Content/Default` druckt bei einem Container **kein** `classAttr` an das
`div#c{uid}`; die Klassen gehen über `{class}` an das jeweilige Template und landen
dort an einem inneren Element. Für `frame-ruler-before` heißt das: Das Pseudoelement
wird innerhalb des Wrappers gezeichnet, beim Hintergrundbild also hinter dem Bild. Und
`ParallaxWrapper.fluid.html` wie `SwiperContainer.fluid.html` geben `{class}`
überhaupt nicht aus, dort fiel die Klasse vollständig weg.

Klassen, die das Element als Ganzes beschreiben, gehören an das Element mit der ID —
die Linien, weil sie Pseudoelemente im Fluss sind, der Einzug, weil er die Überschrift
mitnehmen muss. `BootstrapProcessor` sammelt beide jetzt in `outerAttr` (vormals
`indentAttr`), löst `frame-*` bei Containern aus `class` heraus und das Layout druckt
sie neben die ID. Ausgenommen ist das Accordion: Das Layout rendert es ohne dieses
`div`, dort bleibt die Klasse, wo sie war.

### Behoben — `content_margin_top` in Spalten-Containern

Der automatische Abstand galt auch für Inhaltselemente in zwei-, drei-, vier- und
sechsspaltigen Containern. Dort regelt die Rinne des Rasters den Abstand; ein
Margin darüber schiebt die Spalten gegeneinander aus der Flucht, weil jede Spalte
mit einem anderen Element beginnt. `DefaultHelper` nimmt jetzt beide
Container-Listen aus — `TX_CONTAINER_GRID` und `TX_CONTAINER`.

### Behoben — Abstand unter dem letzten Absatz in Alerts

Die Regel `div.alert > *:last-child { margin-bottom: 0 }` erreichte Absätze nicht,
die im RTE-Feld `bodytext` stecken. Sie gilt jetzt auch dort.

### Behoben — Backend-Stylesheet verbog das Karten-Raster aller Module

Gemeldet als [#527](https://github.com/t3solution/t3sbootstrap/issues/527). Seit
5.3.30 lädt die Extension bei `preview = 1` die Datei `bestyles.css` als
Backend-Stylesheet. Darin stand eine Regel ohne jede Eingrenzung:
`@container (min-width: 992px) { .card-size-small { width: calc(50% - …) !important } }`.
Sie traf jedes Backend-Modul, das die Karten des Cores benutzt — unter „Hilfe → Über"
standen statt vier nur noch zwei Karten je Reihe, und wegen `!important` schlug sie
auch `.w-100` fremder Module.

Der Ansatz war dazu von Grund auf falsch: Der Core bemisst diese Karten nicht über
`width`, sondern über `grid-template-columns` am `.card-container` — die Karten sind
Grid-Items. Eine feste Breite ändert die Spaltenaufteilung nicht, sie lässt die Karte
aus ihrer Zelle laufen. Breiter macht der Core eine Karte mit `grid-column`
(so ist `.card-size-medium` gebaut). Die Klasse `card-size-small` kommt in der
gesamten Extension sonst nirgends vor — die Regel konnte also nur fremde
Oberflächen treffen. Ersatzlos entfernt.

Im selben Zug eingegrenzt: `.settings-category-description` und
`.settings-category-headline` standen ebenfalls unbegrenzt mit `max-width: 90% !important`
in der Datei. Beide gelten jetzt nur noch im Site-Settings-Editor
(`[data-module-name="site_configuration"]`) und kommen ohne `!important` aus.

### Behoben — Offcanvas-Menü: Klasse `undefined`, Suchfeld, Ausrichtung

Im Markup des Offcanvas stand eine Klasse namens `undefined`:

```html
<div id="navbarToggler" class="offcanvas offcanvas-end bg-primary undefined">
```

Im ausgelieferten HTML steht sie nicht — sie kommt aus `t3sbOffcanvas()`. Die Funktion
setzt zwei Farbklassen (`utilColorArr[0]` und `[1]`), der `ConfigProcessor` liefert mit
`'bg-' . $navbarColor` aber nur eine. `classList.add(undefined)` schreibt daraufhin die
Zeichenkette „undefined" als Klasse ins DOM. Die Funktion arbeitet jetzt über die
gefilterte Liste und setzt so viele Klassen, wie ankommen — eine wie zwei.

Dieselbe Datei, zweiter Fund: `t3sbNavbarSearchbox()` greift unterhalb des Breakpoints
ohne Prüfung auf `document.querySelector('.navbar form')` zu, während der Zweig darüber
brav `if (form)` fragt. Ohne Suchformular in der Navbar brach die Funktion ab. Jetzt
steht die Prüfung am Anfang.

**Panel und Leiste sind dasselbe Markup.** Unterhalb des Breakpoints ist das Offcanvas
ein Panel, darüber die waagerechte Navbar — in CSS war dieser Zustand bisher nicht
unterscheidbar. `t3sbOffcanvas()` kennt ihn, weil sie Viewport und Breakpoint ohnehin
vergleicht, und markiert ihn jetzt mit `t3sb-offcanvas-panel`. Daran hängen zwei neue
Regeln, die nur im Panel gelten:

- Das Suchformular bekommt eine Trennlinie und Luft nach oben, statt direkt unter dem
  letzten Menüpunkt zu kleben
- Die Ausrichtungsoptionen der waagerechten Navbar werden neutralisiert. Sie erreichen
  das Panel über dieselbe Klasse: `nav-fill` und `nav-justified` zentrieren dort jede
  Beschriftung (Bootstrap setzt `text-align` auf ihre Kinder), `ms-auto` schiebt den
  ganzen Block an den Rand — beides kämpft im Panel mit dem linksbündigen Titel

Das Suchfeld selbst (`Resources/Private/Extensions/ke_search/…/setup.typoscript`) trug in
der Variante **ohne** Schaltfläche ein `me-2` — der Abstand zur Schaltfläche, die es dort
nicht gibt. Das Feld hörte dadurch vor dem Rand auf. Platzhalter und `aria-label` kommen
jetzt aus der Sprachdatei statt fest auf Deutsch bzw. Englisch dazustehen, und die
Schaltfläche der zweiten Variante heißt nicht mehr fest „Search" und ist nicht mehr grün.

### Entfernt — Debug-Template im Container-Ordner

`Resources/Private/Templates/Container/Default.fluid.html` enthielt nichts als ein
`<f:debug>` über alle Variablen. Kein Template referenziert es; im Release hat es nichts
zu suchen.

---

## 5.3.53 — TypoScript-Conditions, Abstände, FlexForm

Betrifft die folgenden Dateien:

```
ext_emconf.php
composer.json
Classes/Helper/DefaultHelper.php
Classes/DataProcessing/BootstrapProcessor.php
Configuration/TypoScript/Page/_main.typoscript
Configuration/TypoScript/Page/Register.typoscript
Configuration/TypoScript/Lib/ContentElement.typoscript
Configuration/FlexForms/Container/MasonryWrapper.xml
```

> **Nach dem Update: Cache leeren.** Die Bewertung der Conditions und die
> FlexForm-Struktur liegen im Cache. Eine Datenbankanalyse ist nicht nötig.

### Behoben — TypoScript-Conditions warfen Syntaxfehler

Im Log stand bei jedem Aufruf:

```
TypoScript condition [traverse(site("configuration"), "settings/bootstrap/disable/jquery")
== false ||  == 0] could not be parsed: Unexpected token "operator" of value "=="
```

Die Konstante war nicht unauflösbar, sie löste sich zu einem **Leerstring** auf.
`bootstrap.disable.jquery` ist in `settings.definitions.yaml` als `type: bool`
deklariert, und Site-Settings behalten beim Flatten ihren PHP-Typ. Der
Condition-Substitutor setzt den Wert per String-Cast ein: `true` wird zu `1`,
`false` zu `` — und ungequotet bleibt dann `|| == 0` stehen.

Der Fehler trat also genau dann auf, wenn jemand jQuery **einschaltete**.

Schwerer als das Log-Rauschen wog die Folge: der Core fängt den `SyntaxError`
und setzt das Verdikt auf `false`. Damit fiel der gesamte Block weg — auch der
`traverse()`-Teil, der korrekt `true` geliefert hätte. **jQuery ließ sich nicht
aktivieren.**

Die Konstante steht jetzt in Anführungszeichen; `"" == "0"` ist eine gültige,
falsche Aussage statt eines Parse-Fehlers, und `traverse()` entscheidet wieder.

Vier weitere Conditions derselben Bauart sind mitgezogen —
`backgroundImageEnable`, `lightboxSelection` (zweimal) und `ext.news` (zweimal).
Deren Konstanten kommen aus `t3sbconstants.typoscript` beziehungsweise aus
`addTypoScriptConstants()` in `ext_localconf.php`, sind also immer Strings und im
Normalbetrieb unkritisch. Fehlt eine dieser Quellen — frische Installation vor dem
ersten Speichern des Konfigurations-Datensatzes, Install Tool im Failsafe-Modus —,
bleibt `{$…}` als Literal stehen und es knallt genauso.

### Behoben — `content_margin_top` im Footer und im Jumbotron

Jumbotron (`colPos 3`), Footer-Spalte (`4`) und erweiterter Inhalt (`20`/`21`)
fielen schon in 5.3.52 durch die Prüfung `colPos = 0 OR colPos > 199` heraus. Der
Footer als **eigene Seite** nicht — dessen Elemente liegen in `colPos 0` wie auf
jeder anderen Seite.

`getDefaults()` bekommt dafür jetzt `$containerConfig` übergeben und vergleicht
`footerPid` mit der `pid` des Elements; `getContainerClass()` hatte dieses Merkmal
längst, nur kam es nie an. Der Parameter hat eine Vorgabe (`array $containerConfig = []`),
damit ein eigener Aufruf aus einem Sitepackage nicht bricht.

### Behoben — veraltete TCA-Einstellung im Masonry-FlexForm

`shuffleCategories` trug noch `enableMultiSelectFilterTextfield`. Der Core wirft die
Einstellung seit v13 in `TcaMigration` per `unset()` weg und schreibt dabei eine
Deprecation-Meldung ins Log — bei jedem Aufbau der TCA. Das Suchfeld über der
Mehrfachauswahl ist seitdem ohnehin immer da, die Zeile war also schon wirkungslos,
als sie geschrieben wurde. Entfernt; am Formular ändert sich nichts.

---

## 5.3.52 — Überzeile, Hintergrundvideo, Seitentitel, Sprungmarken, Masonry-Filter

Betrifft die folgenden Dateien:

```
ext_tables.sql
Classes/Domain/Model/Config.php
Classes/DataProcessing/ConfigProcessor.php
Classes/Utility/BackgroundImageUtility.php
Configuration/TCA/tx_t3sbootstrap_domain_model_config.php
Configuration/TCA/Overrides/tt_content_newCType.php
Configuration/TypoScript/Page/Template.typoscript
Configuration/Sets/T3sbootstrap/constants.typoscript
Configuration/Sets/T3sbootstrapImage/settings.definitions.yaml
Resources/Private/Language/locallang_db.xlf
Resources/Private/Language/de.locallang_db.xlf
Resources/Private/Partials/Content/Field.fluid.html
Resources/Private/Partials/Content/Header/All.fluid.html
Resources/Private/Partials/FluidStyledContent/Header/All.fluid.html
Resources/Private/Partials/Page/Jumbotron.fluid.html
Resources/Private/Partials/Page/Title.fluid.html
Resources/Private/Partials/Page/Breadcrumb.fluid.html
Resources/Private/Partials/Page/ExpandedContent/Top.fluid.html
Resources/Private/Partials/Page/ExpandedContent/Bottom.fluid.html
Resources/Private/Templates/Container/BackgroundWrapper.fluid.html
Resources/Private/Templates/Container/CollapsibleContainer.fluid.html
Resources/Private/Templates/Container/FourColumns.fluid.html
Resources/Private/Templates/Container/RowColumns.fluid.html
Resources/Private/Templates/Container/SixColumns.fluid.html
Resources/Private/Templates/Container/ThreeColumns.fluid.html
Resources/Private/Templates/Container/TwoColumns.fluid.html
ext_conf_template.txt
Classes/Command/Anchor.php
Classes/Service/AnchorService.php
Classes/Updates/AnchorUpgradeWizard.php
Classes/Helper/DefaultHelper.php
Classes/Wrapper/BackgroundWrapper.php
Classes/EventListener/AssetRenderer/IsInline.php
Configuration/TCA/Overrides/tt_content_container.php
Configuration/TypoScript/Content/_main.typoscript
Configuration/FlexForms/Container/BackgroundWrapper.xml
Resources/Private/Language/locallang_be.xlf
Resources/Private/Language/de.locallang_be.xlf
Resources/Private/Partials/MainAssets.fluid.html
Resources/Private/Partials/FunctionAssets.fluid.html
Resources/Private/Backend/ContainerPreview/**/two_columns/Preview.fluid.html
Classes/Wrapper/MasonryWrapper.php
Configuration/FlexForms/Container/MasonryWrapper.xml
Resources/Private/Templates/Container/MasonryWrapper.fluid.html
Resources/Public/JavaScript/MasonryFilter.js
Resources/Public/JavaScript/shuffle.mjs
```

> **Nach dem Update: Datenbankanalyse erforderlich.** Es kommen fünf Spalten
> dazu — `tt_content.tx_t3sbootstrap_supraheader_class` sowie in
> `tx_t3sbootstrap_domain_model_config` die vier Felder `jumbotron_bgvideo`,
> `jumbotron_bgvideo_autoplay`, `jumbotron_bgvideo_loop` und
> `jumbotron_bgvideo_overlay`.
>
> ```
> vendor/bin/typo3 extension:setup
> vendor/bin/typo3 cache:flush
> ```
>
> Danach den Konfigurations-Datensatz einmal speichern: das schreibt die
> erzeugten TypoScript-Dateien neu, sonst fehlen die neuen Konstanten.

### Hintergrundvideo im Jumbotron

Ein lokales Video aus „Medien" kann jetzt als Jumbotron-Hintergrund laufen — im
gewöhnlichen Jumbotron mit Seitenverhältnis genauso wie in der Vollbild-Section.
Neu in der Konfiguration unter *Jumbotron → Background* die Palette
**Background Video** mit vier Feldern: Schalter, Autoplay, Endlosschleife und
Abdunklung in Prozent.

Ansätze dafür gab es schon, nur konnten sie nicht funktionieren.
`localFullHeightBgVideo` verlangte drei Dinge gleichzeitig — Quelle `page`, die
**erste** Datei in `pages.media` mit MIME `video/mp4` und zusätzlich
„Full height section" — und schrieb dann `src="{bgSlides.0}"`. Dort steht aber
das Ergebnis von `getJumbotronBgImage()`, also CSS und keine Datei-Adresse. Die
neue Erkennung sucht die erste Datei mit einem `video/`-Typ an beliebiger Stelle
der Liste und nimmt ihre öffentliche Adresse.

Auf jeder Ebene der Rootline hat das Video Vorrang vor dem Bild. Ohne diese
Reihenfolge erbte eine Seite mit Video das Bild ihres Vorfahren, weil die
Bildsuche zuerst fündig wurde. Online-Medien (YouTube, Vimeo) fallen von selbst
heraus: sie tragen in FAL keinen `video/`-Typ — und ein eingebettetes Video
lässt sich ohnehin nicht stumm unter einen Text legen.

Ohne Autoplay bekommt das Video Bedienelemente. Damit der Zeiger sie erreicht,
trägt der Wrapper dann `has-controls`; Links und Schaltflächen im Kopf bleiben
trotzdem anklickbar.

### Überzeile: eigene Klasse, und sie erscheint wieder zuverlässig

`tx_t3sbootstrap_supraheader_class` ist neu — dieselbe Auswahlliste wie bei der
Überschrift, als Kopie ihrer TCA-Definition statt als zweite gepflegte Liste.
Die Linien-Varianten (`h-line-*`) sind ausgenommen: sie sind auf die Größe einer
Überschrift abgestimmt. Text und Klasse stehen in einer Palette nebeneinander.

Zwei Fehler dazu:

* `Content/Field.fluid.html` gab Leerraum aus, wenn ein Feld leer war. In Fluid
  ist eine Zeichenkette aus Leerzeichen wahr — es entstand ein leeres
  `<p class="supraheader">`. Die Datei ist jetzt einzeilig, und die Werte laufen
  durch `f:format.trim`.
* Die Überzeile verschwand, sobald die Überschrift leer blieb. Sie steht aber
  oft allein über einem Element („Schritt 2 von 4" braucht nichts darunter).
  Sie zählt jetzt mit, wenn es um die Frage geht, ob es überhaupt einen Kopf
  gibt — in beiden Header-Partials und in den sieben Container-Templates, die
  ihre eigene Bedingung mitbringen.

### Seitentitel und Jumbotron-Hintergrund

* `page_titlecontainer` wurde nie ausgewertet. Der Wert wird jetzt im
  `ConfigProcessor` aufgelöst und in `Page/Title.fluid.html` angewendet; die
  Stellen, die den Titel bereits in einem Container rendern (Jumbotron,
  Breadcrumb, ExpandedContent), setzen `pageTitleSkipContainer` und vermeiden so
  den zweiten Container.
* `page_titlealign` kennt die Werte `right` und `left`; Bootstrap 5 schreibt
  `text-end` und `text-start`. Das wird jetzt abgebildet.
* Die Beschriftungen von `jumbotron_alignitem` waren irreführend: dort bedeutet
  `right` unten und `left` oben, weil `align-items-*` auf die Querachse wirkt.
* Der Jumbotron-Hintergrund nimmt nur noch Dateien, aus denen sich ein
  CSS-Hintergrundbild bauen lässt (`onlyImages()`); ein Video oder PDF in
  „Medien" ließ die Suche vorher auf der falschen Datei abbrechen. Der
  Bild-Slider entsteht nicht mehr, wenn es gar keine Bilder gibt.
* **Erweiterter Inhalt mit „content slide" blieb leer.** Ob oben oder unten
  überhaupt etwas auszugeben ist, entscheidet `hasContent()`. Geprüft wurde nur
  die aktuelle Seite — bei aktivem Slide liegt der Inhalt aber womöglich weiter
  oben in der Rootline. Der Bereich entfiel dann vollständig, obwohl geerbter
  Inhalt vorhanden war. Jetzt wird bei aktivem Slide die ganze Rootline geprüft.
* Neu: `jumbotronBgimageIgnoreDoktypes`. Seitentypen, deren „Medien" ein
  Teaserbild sind und kein Hintergrund, überschreiben den Bilderstapel des
  Rootbereichs nicht mehr. Neben der Konstante für Integratoren gibt es eine Liste, in die sich
  andere Extensions in ihrer `ext_localconf.php` eintragen können.

### Sprungmarken und Abstände

Der Sprung auf einen Anker landete zu hoch. Gerechnet wurde mit der Höhe der
fixierten Navbar — ein zusätzlich am oberen Rand klebender Breadcrumb blieb
unberücksichtigt. `t3sbMeasureStickyTop()` in `MainAssets.fluid.html` misst jetzt
die **tiefste Unterkante** aller oben fixierten Elemente (`position: fixed` oder
`sticky`), nicht die Summe ihrer Höhen: bei einer 70 px hohen Navbar und einem
Breadcrumb, der bei `top: 0` bis 123 px reicht, sind 123 px verdeckt, nicht 193.

Das Ergebnis liegt als `window.t3sbStickyTop` bereit und wird als
`scroll-padding-top` an `<html>` geschrieben. Damit gilt derselbe Wert für den
nativen Sprung, für `:target` und für `scrollIntoView()` — vorher rechnete jede
Stelle für sich. `t3sbScrollToAnchor()` in `FunctionAssets.fluid.html` nutzt ihn
ebenfalls und fällt auf die bloße Navbar-Höhe zurück, wenn `MainAssets` fehlt.
Der eigene Zuschlag kommt aus `sectionmenu_anchor_offset` der T3SB-Konfiguration;
die Beschreibung des Feldes ist entsprechend erweitert.

`content_margin_top` wirkte nur in der Hauptspalte. `DefaultHelper` prüft jetzt
`colPos = 0 OR colPos > 199` und lässt eine bereits vorhandene `m*-`-Klasse
unangetastet.

**Innerhalb eines Wrappers greift der Abstand nicht** — Hintergrund-Wrapper,
Accordion, Modal, Card-Wrapper und die übrigen aus `BootstrapProcessor::TX_CONTAINER`.
Ein Wrapper bringt seinen eigenen Innenabstand mit; das erste Element darin schöbe
sonst eine Lücke zwischen Wrapperkante und Inhalt. Die **Spalten-Container**
(`TX_CONTAINER_GRID`: 2, 3, 4, 6 Spalten, Row Columns) behalten ihn, dort stehen die
Elemente untereinander und brauchen den Rhythmus. Entschieden wird am `parentCType`,
den `getDefaults()` ohnehin übergeben bekommt.

Der Wrapper selbst bekommt den Abstand weiter — er steht in der Hauptspalte. Trägt er
eine Überschrift, geht er auf den **Header** statt auf die Section
(`marginTopOnHeader` aus `BackgroundWrapper`).

### Background-Wrapper, Vorschau, Speaking ID

Neue Checkbox **Header inside** (`headerInside` im sDEF-Sheet von
`BackgroundWrapper.xml`): Überschrift und Überzeile liegen dann **in** der
`section.background-image` statt darüber. Der Kopf wird in `SectionInner` und
`SectionOverlayInner` ausgegeben, und die Zählbedingungen der Section
berücksichtigen ihn, damit sie nicht an einem leeren Spaltenzähler scheitern.

* **Container-Vorschau fehlte innerhalb eines Wrappers.** Die Vorschau-Templates
  sind über `page.tsconfig` als `templates.typo3/cms-backend.…` registriert und
  greifen nur im View, den TYPO3 selbst baut. `B13\Container\Backend\Preview\GridRenderer`
  zeichnet verschachtelte Raster mit einem eigenen View aus
  `getGridPartialPaths($CType)` — ohne Registrierung fällt der auf die Defaults
  von `EXT:container` zurück. Alle 21 Container hängen ihren Pfad jetzt per
  `addGridPartialPath()` an (anhängen statt setzen: Fluid sucht rückwärts, die
  Pfade von `EXT:backend` und `EXT:container` bleiben als Rückfall).
* **Inline-Assets: leere oder halbe Dateien.** `IsInline::inline2TempFile()`
  schrieb direkt an den Zielnamen. Brach der Schreibvorgang ab, blieb eine
  unvollständige Datei liegen und wurde nie erneuert, weil der Name aus dem
  md5 des Inhalts entsteht — gleicher Name, gleicher Inhalt. Geschrieben wird
  jetzt in eine temporäre Datei und atomar umbenannt; eine vorhandene Datei mit
  falscher Größe wird ersetzt.
* „EExtra-Class" im Backend — ein verirrtes `E` im Vorschau-Partial der
  Zwei-Spalten-Container.

**Speaking ID: der Schalter wirkte nur halb.** Die Extension-Option blendet das
Feld `tx_t3sbootstrap_anchor` im Formular ein und aus. Der Upgrade Wizard
*Generate the missing „Speaking ID"* füllte die Anker aber unabhängig davon, und
die Spalte blieb als Slug-Feld registriert, so dass Kopien den Anker des
Originals mitnahmen. Beides fragt die Option jetzt ab; bei ausgeschalteter Option
wird die Spalte gar nicht erst ins TCA aufgenommen.

Gespeicherte Anker bleiben erhalten und werden weiter ausgegeben — das ist
Absicht: die Kopplung an den Schalter hat in 5.3.51 bestehenden Onepage-Seiten
die Anker weggezogen, während das Sektionsmenü weiter darauf verlinkte. Zum
Leeren gibt es den neuen Modus:

```
vendor/bin/typo3 t3sbootstrap:anchor --mode clear            # Trockenlauf
vendor/bin/typo3 t3sbootstrap:anchor --mode clear --execute
```

Dazu: `SlugHelper` erzeugt für ein Element ohne Überschrift den Ersatzwert
`default-<md5>`. Der steht nicht mehr im Quelltext — `tt_content.stdWrap.prepend`
verwirft ihn in einem verschachtelten `stdWrap`, der vor `required` läuft.

### Kategorie-Filter im Masonry-Wrapper

Der Masonry-Wrapper kann seine Kacheln nach **Kategorie** filtern. Die Option
*Filter nach Kategorie (shuffle.js)* im FlexForm blendet über dem Raster eine
Schaltflächenreihe ein — eine je Kategorie, dazu „Alle".

Die Kategorien werden **von Hand ausgewählt** (`shuffleCategories`, Mehrfachauswahl
auf `sys_category`); ihre Reihenfolge ist die Reihenfolge der Schaltflächen. Beschriftet
wird die Reihe über `shuffleLabel` und `shuffleAllLabel`. Gelesen wird die Zuordnung
direkt aus `sys_category_record_mm` für die Kinder des Wrappers — eine gewählte
Kategorie ohne ein einziges Element dort wird weggelassen, eine Schaltfläche zu null
Treffern ist nur im Weg.

**shuffle.js ersetzt masonry.js**, solange der Filter aktiv ist: beide ordnen die Kacheln
an und würden um dieselben Positionen streiten. `masonry.pkgd` wird dann gar nicht
geladen.

Die Bibliothek liegt in der Extension (`Resources/Public/JavaScript/shuffle.mjs`) —
kein CDN-Eintrag und kein Integrity-Hash, der mitgepflegt werden will. Eingebunden wird nur `MasonryFilter.js`; shuffle.mjs steht
als Pfad in `data-t3sb-shuffle-src` und wird per `import()` nachgeladen, weil Shuffle 7
ausschließlich als ES-Modul vorliegt. Schlägt das fehl, filtern die Schaltflächen über
`hidden` weiter — ohne Animation, aber vollständig.

Die Filterwerte stehen in `data-t3sb-categories` an der Zelle und in
`data-t3sb-filter-value` an der Schaltfläche — eigenes CSS und eigene Skripte können
sich daran halten.

Fehlt die Konfiguration, sagt der Wrapper es im Frontend — keine Kategorie gewählt,
Wrapper leer oder kein Element mit einer der gewählten Kategorien. Lautlos verschwinden
ist genau die Art Verhalten, die man später lange sucht.

---

## 5.3.51 — nachträglich: Navbar, RTE-Badges und Lightbox

Version unverändert, betrifft die folgenden Dateien:

```
ext_tables.sql
ext_conf_template.txt
Classes/Domain/Model/Config.php
Classes/DataProcessing/ConfigProcessor.php
Classes/Backend/Hooks/OutsourcedFiles.php
Classes/Backend/EventListener/RTE/FeatureToggles.php
Classes/UserFunction/ExtensionConfigurationInfo.php
Classes/Updates/NavbarBrandImageUpgradeWizard.php
Classes/Updates/RteBadgeSettingUpgradeWizard.php
Configuration/RTE/Default.yaml
Configuration/TypoScript/Page/_main.typoscript
Configuration/TCA/tx_t3sbootstrap_domain_model_config.php
Configuration/Sets/T3sbootstrap/constants.typoscript
Configuration/Sets/T3sbootstrapOptional/settings.definitions.yaml
Resources/Private/Language/locallang_db.xlf
Resources/Private/Language/de.locallang_db.xlf
Configuration/TypoScript/Lib/ContentElement.typoscript
Resources/Private/Partials/Content/Media/Type/Image.fluid.html
Resources/Private/Partials/Page/Jumbotron.fluid.html
Resources/Private/Partials/Page/Navbar/Navbar.fluid.html
Resources/Private/Partials/Page/Navbar/Plusicon.fluid.html
Resources/Public/JavaScript/ESM/rte_ckeditor/badge-plugin.js
Resources/Public/Prism/prism.js
Resources/Public/Prism/*.css
Resources/Public/Prism/README.md
```

> **Nach dem Update: Datenbankanalyse erforderlich.** Diese Änderung bringt drei
> neue Spalten in `tx_t3sbootstrap_domain_model_config` mit:
> `navbar_image_width`, `navbar_image_height`, `navbar_image_alt`. Ohne die
> Analyse lässt sich der Konfigurations-Datensatz nicht speichern.
>
> ```
> vendor/bin/typo3 extension:setup
> vendor/bin/typo3 cache:flush
> ```
>
> Alternativ im Install-Tool: *Analyze Database Structure*. Danach optional der
> UpgradeWizard **„Move the navbar brand image settings into the configuration
> record"** — er ist Bequemlichkeit, keine Voraussetzung.

### Brand-Logo: Maße und Alt-Text in den Konfigurations-Datensatz

Breite, Höhe und Alt-Text des Navbar-Logos lagen bisher **ausschließlich** in den
Site-Settings (`bootstrap.navbar.image.width` / `.height` / `.altText`), der Pfad
dagegen wahlweise im Datensatz (`navbar_image`) oder in der Site
(`bootstrap.navbar.image.defaultPath`). Diese Asymmetrie hatte eine unangenehme
Folge: Wer im Datensatz ein abweichendes Logo eintrug, bekam trotzdem die Maße
und den Alt-Text des Site-Logos verpasst — bei mehreren Siteroots je Site war ein
eigenes Logo damit nicht sauber einstellbar.

- Drei neue Felder im Tab **Brand (Logo)**: `navbar_image_width`,
  `navbar_image_height`, `navbar_image_alt`. Sie erscheinen nur, wenn unter
  „Brand Options" ein Logo gewählt ist (`displayCond` auf `image` / `imgText`)
- Für alle vier Werte gilt jetzt dieselbe Rangfolge wie zuvor schon für den Pfad:
  **Datensatz gewinnt, Site-Setting ist Rückfall.** Leer bzw. `0` heißt „nimm den
  Wert aus der Site"
- `Navbar.fluid.html` liest Maße und Alt-Text aus `config.navbar.imageWidth`,
  `…imageHeight` und `…imageAlt` statt aus `settings.navbar.image.*`
- Neuer `NavbarBrandImageUpgradeWizard` holt alle vier Werte je Siteroot aus der
  Site-Konfiguration in den Datensatz — nur dort, wo im Datensatz noch nichts
  steht, und nur wo die Site überhaupt einen Wert trägt. Der Pfad wandert
  mit, obwohl es `navbar_image` schon vorher gab: solange er nur in der Site
  steht, bleibt das Logo über zwei Orte verteilt und die Site-Settings lassen
  sich nicht abräumen
- Die vier Site-Settings **bleiben bestehen**, tragen im Settings-Editor aber
  jetzt `DEPRECATED — …` im Label. Sie zu entfernen würde jede Installation, die
  dort einen Logo-Pfad gesetzt hat, beim Update auf das Bootstrap-Logo
  zurückwerfen. Ohne den Wizard ändert sich an der Ausgabe deshalb nichts

Neue Methode `OutsourcedFiles::rewriteFiles(int $rootPageId)`: Der Wizard schreibt
per QueryBuilder direkt in die Tabelle, also an DataHandler und Frontend-Middleware
vorbei. `ensureFilesExist()` greift aber nur bei *fehlenden* Dateien, der
DataHandler-Hook nur beim Speichern im Backend — die abgeleiteten Konstanten wären
hinter der Datenbank zurückgeblieben und der Wizard damit still wirkungslos
gewesen.

### Neu — RTE: Prism-Themes liegen jetzt in der Extension

Die acht Theme-Ordner unter `Resources/Public/Prism/` gehören ab jetzt zum
Auslieferungsumfang — vorher verwies `ext_conf_template.txt` auf Verzeichnisse,
die niemand hatte. Neu dazugekommen ist **Funky**, damit sind alle acht Themes
verfügbar, die der Downloader auf prismjs.com anbietet.

Jedes Bundle ist PrismJS 1.30.0 mit denselben zwölf Sprachen:

```
markup css clike javascript bash json markup-templating php scss sql typoscript yaml
```

Abweichend vom Downloader liegt die **`prism.js` nur einmal** da, nicht in jedem
Theme-Ordner: sie hängt allein an der Sprachauswahl, nicht am Theme, und war in
allen acht Paketen byte-gleich. Acht Kopien derselben 39 KB wären knapp 300 KB
ohne Gegenwert gewesen. Das Verzeichnis ist deshalb flach, und der Dateiname
eines Themes ist genau der Wert, den die Extension-Konfiguration speichert:

```
Resources/Public/Prism/prism.js
Resources/Public/Prism/Default.css   Dark.css   Coy.css   Funky.css
Resources/Public/Prism/Okaidia.css   SolarizedLight.css   TomorrowNight.css   Twilight.css
```

Im TypoScript lädt jetzt eine Bedingung die Engine — `not in ['0', '1', '']`,
also „irgendein Theme ist gewählt" —, und acht kurze Blöcke wählen das
Stylesheet. Ein `Resources/Public/Prism/README.md` beschreibt, wie die Bundles
gebaut werden, damit das nächste Theme keine Archäologie erfordert.

Eine Feinheit beim Nachbauen aus dem npm-Paket: die minifizierte
`prism-funky.css` bringt als einzige noch das CSS des Diff-Highlight-Plugins mit,
das hier nichts zu suchen hat (kein Plugin ausgewählt) — es ist entfernt.

### Neu — RTE: Badges als eigenes Toolbar-Dropdown

Die 16 Einträge „Badge \*" und „Pill Badge \*" sind aus dem Styles-Dropdown
verschwunden und stecken jetzt in einem eigenen Toolbar-Eintrag **Badge** —
ein Dropdown für beides, oben die acht normalen Badges, unten die acht Pills,
darüber „No badge" zum Entfernen. Damit schrumpft das Styles-Dropdown von 57 auf
41 Einträge.

**Das Markup ist unverändert** — `<span class="badge text-bg-primary">` bzw. mit
zusätzlichem `rounded-pill`. Bestehende Inhalte brauchen deshalb keine
Migration: sie werden beim Öffnen erkannt, sind über das neue Dropdown änderbar
und werden unverändert zurückgeschrieben.

Neues Plugin `Resources/Public/JavaScript/ESM/rte_ckeditor/badge-plugin.js`. Es
ist ein echtes Editor-Feature statt zweier Style-Gruppen, und das hat einen
handfesten Grund: beim Styles-Feature hängt das Überleben der Klassen daran,
dass der Eintrag im Dropdown steht — schaltet man die Gruppe ab, müssen die
Klassen erst in die HTML-Whitelist gerettet werden. Hier stehen sie im Schema und
werden in beide Richtungen konvertiert, überleben also auch in Presets, deren
General-HTML-Support-Whitelist nur `<div>` abdeckt.

Eine Feinheit beim Upcast: Die Pill-Varianten sind mit höherer Priorität
registriert als die normalen. Ein `<span class="badge rounded-pill text-bg-primary">`
trägt auch die beiden Klassen, auf die der einfache Matcher passt — ohne die
Reihenfolge würde aus jeder Pill ein normales Badge und `rounded-pill` bliebe als
Rest für den General HTML Support übrig.

#### Umbenannte Einstellung

`rteStyleBadges` → **`rteBadge`** (Page-TSconfig: `styleBadges` → `badge`).

Der alte Schlüssel **gewinnt weiterhin, solange er in der gespeicherten
Konfiguration steht.** Das ist bewusst andersherum als es klingt:
`synchronizeExtConfTemplateWithLocalConfiguration()` trägt beim Update jeden
neuen Schlüssel aus `ext_conf_template.txt` mit seinem Vorgabewert ein — nach dem
Update steht dort also `rteBadge = 1`, ohne dass jemand das entschieden hätte.
Würde der neue Schlüssel gewinnen, wäre die alte Entscheidung still
überschrieben.

Der alte Schlüssel verschwindet auf zwei Wegen: durch den neuen
`RteBadgeSettingUpgradeWizard`, oder sobald das Formular der
Extension-Konfiguration einmal gespeichert wird — der Install-Tool-Controller
ersetzt die gesamte Konfiguration durch das, was das aus `ext_conf_template.txt`
gebaute Formular abschickt.

`FeatureToggles` kennt dafür zwei neue Schlüssel je Feature, `legacyExtconf` und
`legacyFeature`, die auch für künftige Umbenennungen taugen.

### Behoben — Background-Wrapper im Jumbotron ohne Container blieb unsichtbar

Ein Background-Wrapper mit lokalem Video im Jumbotron wurde nicht angezeigt, sobald
für den Jumbotron **kein Container** gewählt war. Kein Fehler in der Konsole, kein
leerer Bereich — die Sektion war schlicht **0 Pixel breit**.

Die Kette in `Page/Jumbotron.fluid.html`: `.jumbotron` ist ein Flex-Container, der
Wrapper mit `alignItem` darin also ein Flex-Item **ohne eigene Breite** — er
schrumpft auf seinen Inhalt. Darunter hängt `jumbotron-content.w-100`, dessen
100 % sich auf eine Breite beziehen, die es zu dem Zeitpunkt noch nicht gibt. Und
das einzige, was Breite beisteuern könnte, ist beim lokalen Video die `figure` —
die Bootstrap über `.ratio` **absolut positioniert**, womit sie zur Breite des
Elternteils nichts beiträgt. Alles rechnet sich auf 0 herunter.

Sichtbar wird das nur ohne Container, weil sonst der Container-`<div>` die Breite
setzt. Behoben mit `w-100` an diesem einen Wrapper — genau so, wie es die zweite
Variante weiter oben im selben Partial schon macht.

Am Live-Objekt gemessen und gegengeprüft: Sektion und Video gehen von 0 × 0 auf
1280 × 311 bzw. 1280 × 720, die Höhe entspricht dem eingestellten
Seitenverhältnis 37:9.

### Behoben — Lightbox ignorierte jeden Bildzuschnitt

`tx_t3sbootstrap_zoom_orig` („Originalbild für Lightbox verwenden") war ohne
Wirkung — und zwar, weil das, was die Option abschalten soll, ohnehin nie
stattfand.

In `lib.contentElement.settings.media.popup` stand `crop =`: eine gesetzte, aber
leere Eigenschaft. `ContentObjectRenderer::getCropAreaFromFileReference()` prüft
mit `isset($fileArray['crop'])`, ob TypoScript den Zuschnitt vorgibt — **nicht,
ob dort etwas drinsteht**. Ein leeres `crop =` genügt also, damit der Zuschnitt
der Dateireferenz übersprungen wird. Die Lightbox zeigte immer das ungeschnittene
Bild, ganz gleich was im Bildeditor eingestellt war und ganz gleich, wie die
Option stand.

Ersetzt durch `crop.data = file:current:crop` — die Schreibweise, die
EXT:fluid_styled_content selbst verwendet. Der `ClickEnlarge`-ViewHelper setzt
die zu öffnende Datei per `setCurrentFile()`, damit entscheidet die Option jetzt
wieder selbst:

- **aus** → die Dateireferenz, also mit ihrem Zuschnitt
- **an** → das Originalbild; ein `File` trägt keine `crop`-Eigenschaft, der
  Zuschnitt entfällt

> **Sichtbare Änderung:** Wer Bilder zuschneidet und die Lightbox nutzt, bekommt
> ab jetzt den Zuschnitt auch in der Lightbox zu sehen — bisher öffnete sie immer
> das volle Bild. Wer das so beibehalten will, aktiviert je Element
> „Originalbild für Lightbox verwenden".

Dazu in `Media/Type/Image.fluid.html` ein Rückfall: `originalFile` gibt es nur auf
einer Dateireferenz. Kommen die Bilder aus einer Dateisammlung oder einem Ordner,
liefert der `GalleryProcessor` blanke `File`-Objekte — der Ausdruck blieb leer und
der ViewHelper bekam `null` für ein Pflichtargument.

### Behoben — Navbar mit Plus-Icon

Bei aktivem `navbar_plusicon` rutschte der Plus-Button auf eine eigene Zeile unter
den Menüpunkt, blieb ungestylt und trug zusätzlich den Bootstrap-Caret (`+▾`).

Ursache war ein Fluid-Ausdruck in `Plusicon.fluid.html`:

```
@media (min-width: {settings.navbar.{settings.config.navbarBreakpointWidth}}px)
```

`settings.config.navbarBreakpointWidth` ist bereits der **Pixelwert** (bei „lg"
also 992), gesucht wurde damit `settings.navbar.992` — ein Schlüssel, den es nicht
gibt; `settings.navbar` hält `sm`/`md`/`lg`/`xl`/`xxl`. Heraus kam
`@media (min-width: px)`, eine ungültige At-Regel, die jeder Browser samt ihrem
**gesamten Inhalt** verwirft. Damit fiel die komplette Desktop-Darstellung des
Plus-Icons weg — inklusive der Regel, die den Caret ausblendet.

Die Bedingung nimmt jetzt den Breakpoint-Schlüssel (`navbarBreakpoint`) und fällt
auf 768 zurück, falls der Breakpoint auf „no" steht.

---

## 5.3.51

### Neu — RTE

- Toolbar-Item **Columns**: 2, 3 oder 4 Bootstrap-Spalten direkt im Editor
- Toolbar-Item **Margin**: Dropdown für `mt-1…mt-5` / `mb-1…mb-5`, oben und unten
  unabhängig voneinander
- **Code Block** (`<pre><code>`) mit 13 Sprachen inkl. TypoScript, YAML und SCSS,
  dazu **Inline-Code** für einzelne Wörter im Satz
- **18 Feature-Schalter** in der Extension-Konfiguration, Kategorie „RTE", pro
  Seitenbaum übersteuerbar per Page-TSconfig:

  ```
  RTE.t3sbootstrap.features {
      columns = 0
      codeBlock = 0
  }
  ```

  Ein abgeschalteter Schalter blendet nur den Toolbar-Eintrag aus. Das CKEditor-
  Plugin bleibt geladen, bestehende Inhalte bleiben editierbar und werden beim
  Speichern nicht verändert.
- Zweites Preset **`t3sbootstrap_extended`**: gleicher Editor, aber die General-
  HTML-Support-Whitelist behält CSS-Klassen auf den üblichen Textelementen.
  Opt-in, weil die Whitelist zugleich als Paste-Filter dient — zu aktivieren mit
  `RTE.default.preset = t3sbootstrap_extended`
- Enter bzw. Backspace steigt aus Alert- und Spalten-Blöcken aus, statt am Ende
  des Feldes in einer Sackgasse zu landen

### Neu — sonstiges

- Option **Speaking ID**: blendet das Feld „Anchor" (`tx_t3sbootstrap_anchor`)
  im Backend ein. Die Option steuert ausschließlich die Sichtbarkeit des Feldes —
  gerendert wird der Anchor-`<span>` unverändert für jedes Element, das im
  Section-Index steht und einen Wert im Feld hat, also auch bei abgeschalteter
  Option. Andernfalls verlören bestehende Seiten ihre Anker, während die
  Section-Menü-Links der Navbar weiter darauf zeigen (One-Page-Layout)
- `icon-link` und `icon-link icon-link-hover` sind im Link-Wizard wählbar. Die
  Hover-Animation läuft jetzt auch mit EXT:iconpack (`<i>`, `<svg>`, `<img>`,
  `[aria-hidden="true"]`), nicht nur mit Bootstraps eigenem `.bi`
- Extension-Konfiguration: sprechende Tab-Labels statt kleingeschriebener
  Kategorienamen; `flexformDir` von „Basic" nach „FlexForm" verschoben

### Behoben

- `.t3sbs-anchor` liegt jetzt `position: absolute`. Innerhalb einer `.row` war
  der Span ein Geschwister der Spalten, wurde von `row-cols-*` und dem CSS-Grid
  als Spalte mitgezählt und verschob das Layout um eins

---

## 5.3.51 — nachträglich eingespielte Bugfixes

Version unverändert, betrifft die folgenden Dateien:

```
Classes/Wrapper/BackgroundWrapper.php
Classes/DataProcessing/GalleryProcessor.php
Classes/ViewHelpers/Backend/InfoViewHelper.php
Classes/Controller/ConfigController.php
Classes/Command/CdnToLocal.php
Classes/Command/CustomScss.php
Classes/Updates/IconpackTitleUpgradeWizard.php
Classes/Updates/IconpackHeaderUpgradeWizard.php
Resources/Private/Language/locallang.xlf
Resources/Private/Language/de.locallang.xlf
```

### Fatal Errors im Frontend

- **Background-Wrapper mit lokalem Video:** `trim(null)` beim ersten Speichern.
  Das ganze `localvideo`-Sheet hängt an `displayCond → isLocalVideo`, und diese
  Bedingung prüft die bereits gespeicherte assets-Relation. Beim ersten Speichern
  wurden die Felder daher nie gerendert und nie geschrieben. Betrifft ebenso
  `loop`, `mute`, `shift`, `alignVideoItem` und `localControls`
- **Galerie aus Dateisammlung oder Ordner:** `floor(null)`, weil `$mediaWidth`
  nur innerhalb eines `instanceof FileReference` gesetzt wurde — Dateisammlungen
  liefern aber `File`. Die Prüfung deckt jetzt `FileInterface` ab
- **Masonry-Wrapper ohne FlexForm:** `strpos(null, …)` in `getMansoryColumns()`

### Falsche Ausgabe

- **Seitenverhältnis im Background-Wrapper war invertiert.** Der Value Picker des
  FlexForms speichert Höhe zuerst (`37by9` hat den Wert `9/37`), die Formel
  rechnete aber Breite/Höhe — aus 24,3 % wurden 411 %. `resolveAspectRatio()`
  normalisiert jetzt alle Schreibweisen (`9/37`, `37/9`, `16/9`, `37:9`, `37by9`,
  `37x9`) auf dasselbe `WxH` wie `ConfigProcessor` und `BootstrapProcessor`

### Sicherheit

- **Stored XSS im Seitenmodul.** `InfoViewHelper` hat `$escapeOutput = false`, die
  Ausgabe läuft durch `f:format.raw()`, und „Extra Class" / „Header Extra Class"
  sind freie Eingabefelder. Alle aus einem Record stammenden Werte werden jetzt
  mit `htmlspecialchars()` behandelt
- **Config-Export und -Import ohne Rechteprüfung.** Das Modul ist mit
  `access => user` registriert, die PID kam ungeprüft aus der URL. Jetzt Prüfung
  über `doesUserHaveAccess()` (`PAGE_SHOW` für Export, `PAGE_EDIT` für Import),
  Voll-Export nur für Admins, und die Siteroot-Auswahl zeigt nur erlaubte Seiten

### Datenverlust in den CLI-Commands

- **`t3sbootstrap:cdnToLocal`** löschte die Zieldatei vor dem Download und schrieb
  bei einem 404 den `false`-Rückgabewert von `getURL()` weiter. Jetzt wird zuerst
  heruntergeladen, dann über eine temporäre Datei atomar getauscht; ein
  fehlgeschlagener Download liefert `Command::FAILURE`. Fehlt `ext-zip`, werden
  die lokalen Google-Fonts nicht mehr gelöscht, sondern nur gewarnt
- **`t3sbootstrap:customScss`** löschte die Bootstrap-Quellen vor dem Download —
  bei falscher Version oder nicht erreichbarem GitHub blieb nichts übrig und der
  SCSS-Compiler nahm das Frontend mit einem fehlenden `@import` mit. Jetzt
  Staging-Verzeichnis mit Rückfallebene. Zusätzlich: Null-Prüfung auf den
  Config-Datensatz und auf den Bootswatch-Download
- **Iconpack-UpgradeWizards** schrieben ein bloßes `fa7:` und leerten das
  Quellfeld, wenn kein Icon-Name erkannt wurde, und überschrieben bereits
  gesetzte Icons. Die Erkennung nimmt jetzt den ersten `fa-*`-Token, der kein
  Style, Modifier oder Größenkürzel ist; ohne Treffer bleibt der Datensatz
  unangetastet

---

## 5.3.50

Siehe Release-Historie.
