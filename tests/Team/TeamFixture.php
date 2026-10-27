<?php
function teamFixture(bool $assigned=false): array
{
    $stations=[['id'=>1,'name'=>'Wypiek','sector_id'=>7],['id'=>2,'name'=>'Dekorowanie','sector_id'=>8],['id'=>3,'name'=>'Kanapki','sector_id'=>9],['id'=>4,'name'=>'Kasa','sector_id'=>null]];
    $employees=[['id'=>10,'id_shop'=>1,'name'=>'Anna','surname'=>'Kowalska','lang_code'=>'pl','soft_delete'=>0,'workstations'=>[$stations[0]],'money_per_hour'=>20],
        ['id'=>11,'id_shop'=>1,'name'=>'Ewa','surname'=>'Wiśniewska','lang_code'=>'pl','soft_delete'=>0,'workstations'=>[$stations[1]]],
        ['id'=>13,'id_shop'=>1,'name'=>'Piotr','surname'=>'Zieliński','lang_code'=>'en','soft_delete'=>0,'workstations'=>$assigned ? [$stations[2]] : []],
        ['id'=>14,'id_shop'=>1,'name'=>'Nieaktywny','surname'=>'Pracownik','soft_delete'=>1,'workstations'=>[$stations[2]]]];
    $products=[['id'=>1,'name'=>'Chleb <script>window.bad=true</script>','sector_id'=>7,'sector_name'=>'Piekarnia'],
        ['id'=>2,'name'=>'Tort','sector_id'=>8,'sector_name'=>'Cukiernia'],['id'=>3,'name'=>'Kanapka','sector_id'=>9,'sector_name'=>'Kanapki'],['id'=>4,'name'=>'Produkt bez sektora','sector_id'=>null]];
    return ['employees'=>$employees,'workstations'=>$stations,'products'=>$products];
}
