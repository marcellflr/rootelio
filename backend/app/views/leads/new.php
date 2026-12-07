<div class="head"><div><h1>Lead anlegen</h1><p class="sub">Nur der Betrieb ist Pflicht. Mit Website prüft die Werkbank die Seite gleich mit.</p></div></div>
<form method="post" class="card card__body narrow">
  <?= Csrf::field() ?>
  <?php partial('leads/_fields', ['l' => [], 'errors' => $errors]) ?>
  <label class="check"><input type="checkbox" name="check" value="1" checked> Website direkt prüfen (dauert ein paar Sekunden)</label>
  <div class="field"><button class="btn" type="submit">Anlegen</button> <a class="btn btn--ghost" href="/akquise">Abbrechen</a></div>
</form>
