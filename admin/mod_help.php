<?php
$guides = [
    ['product', 'Přidat nový produkt', ['V menu klikněte na „Produkty“.', 'Nahoře klikněte na „Přidat produkt“.', 'Vyplňte název, vyberte kategorii a nahrajte fotku.', 'Klikněte na „Uložit“.']],
    ['product', 'Schovat produkt, který dočasně nemáte', ['V menu „Produkty“ ho vyhledejte.', 'Vypněte u něj přepínač „Na webu“. Až bude zase skladem, zapněte ho.']],
    ['inquiries', 'Vyřídit poptávku', ['V menu klikněte na „Poptávky“.', 'Otevřete poptávku, klikněte na „Začít vyřizovat“ a odpovězte zákazníkovi.', 'Nakonec klikněte na „Vyřízeno“.']],
    ['news_edit', 'Napsat aktualitu', ['V menu „Aktuality“ klikněte na „+ Nová aktualita“.', 'Vyplňte titulek a text a uložte.']],
    ['settings', 'Změnit telefon nebo e-mail na webu', ['V menu „Nastavení webu“ přepište údaj.', 'Dole klikněte na „Uložit nastavení“.']],
    ['users', 'Přidat kolegu', ['V menu „Uživatelé“ vyplňte jeho jméno a e-mail.', 'Vyberte roli a klikněte na „Vygenerovat heslo“.', 'Heslo mu předejte osobně nebo telefonicky.']],
];
?>
<h1>Nápověda</h1>
<?php foreach ($guides as [$need, $name, $steps]): if (!can($need, $role)) { continue; } ?>
  <div class="panel"><h2><?= e($name) ?></h2><ol class="steps"><?php foreach ($steps as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ol></div>
<?php endforeach; ?>
<div class="panel"><h2>Nevíte si rady?</h2><p>Napište nebo zavolejte správci webu. Nic neukládejte, pokud si nejste jistí. Dokud nekliknete na „Uložit“, na webu se nic nezmění.</p></div>
