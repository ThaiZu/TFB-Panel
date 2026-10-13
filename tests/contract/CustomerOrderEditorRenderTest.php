<?php
require dirname(__DIR__,2).'/public/vendor/autoload.php';
$root=dirname(__DIR__,2);
$base='<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/vendors/choices.js/choices.min.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/ui.css"></head><body class="fb-ui"><main class="p-3">{% block content %}{% endblock %}</main><script src="/panel/assets/js/bootstrap.bundle.min.js"></script><script src="/panel/assets/vendors/choices.js/choices.min.js"></script>{% block scripts %}{% endblock %}</body></html>';
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$base]),new Twig\Loader\FilesystemLoader($root.'/views')]),['strict_variables'=>true,'autoescape'=>'html']);
foreach(['pl','en','fr','nl','it'] as $lang) {
    $vars=['root'=>'/panel','csrf'=>'test','currency_symbol'=>'€','editorModal'=>true,'translations'=>json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/franchise.json'),true)];
    $html=$twig->render('client/order/editor-fields.twig',$vars);
    if (!str_contains($html,'data-editor-save') || !str_contains($html,'data-product')) throw new RuntimeException('Shared modal fields missing');
    $dom = new DOMDocument();
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);
    if ($xpath->query('//select[(@data-product or @data-client) and contains(concat(" ", normalize-space(@class), " "), " choices ")]')->length !== 0) throw new RuntimeException('The editor selects must not also opt into the vendor auto-initializer');
    if (str_contains($html, 'data-client-search')) throw new RuntimeException('Client search belongs inside Choices, not a second input');
}
if (file_exists($root.'/views/client/order/new.twig')) throw new RuntimeException('Standalone creation view should be retired');
// Add real CSS/Bootstrap to the previously rendered hub fixture for browser interaction.
$html=file_get_contents('/tmp/tfb-order-hub.html');
$html=str_replace('</head>','<meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/vendors/choices.js/choices.min.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/ui.css"></head>',$html);
// Production loads the vendor after the form exists; its bundled .choices
// initializer must run before the deferred editor script, not in an empty head.
$html=str_replace('</body>','<script src="/panel/assets/js/bootstrap.bundle.min.js"></script><script src="/panel/assets/vendors/choices.js/choices.min.js"></script></body>',$html);
file_put_contents('/tmp/tfb-order-hub.html',$html);
echo "PASS: customer order shared modal form in five languages\n";
