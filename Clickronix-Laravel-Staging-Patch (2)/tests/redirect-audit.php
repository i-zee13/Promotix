<?php
require __DIR__.'/../app/Support/GoogleAdsClickRedirect.php';
use App\Support\GoogleAdsClickRedirect as R;
$id='CXTRK_0123456789ABCDEF';
$cases=[
 ['https://example.com/a?x=1&x=2&v=a%20b#frag','https://example.com/a?x=1&x=2&v=a%20b&cxtrk='.$id.'#frag'],
 ['https://example.com/?gclid=original','https://example.com/?gclid=original&cxtrk='.$id],
 ['https://example.com/','https://example.com/?cxtrk='.$id],
 ['https://example.com/?cxtrk=existing','https://example.com/?cxtrk=existing'],
];
foreach($cases as [$in,$want]) { $got=R::buildRedirectUrl($in,['cxtrk'=>$id,'keyword'=>'foreign','gclid'=>'outer']); if($got!==$want) { fwrite(STDERR,"FAIL $got\n");exit(1); } }
echo "4 redirect construction tests passed\n";
