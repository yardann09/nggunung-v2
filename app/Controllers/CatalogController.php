<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\View;
use App\Models\Catalog;
use App\Services\RentalDates;
use InvalidArgumentException;
use Throwable;
final class CatalogController {
    public function index(): void {
        $start = query('start'); $end = query('end');
        $search = substr(query('q'),0,160); $category = query('category');
        $kind = query('kind'); if (!in_array($kind,['item','package'],true)) { $kind=''; }
        $sort = query('sort');
        if (!in_array($sort, ['name_asc','name_desc','price_asc','price_desc'], true)) { $sort = 'name_asc'; }
        $stockFilter = query('stock');
        if ($stockFilter !== 'available') { $stockFilter = ''; }
        $dates = null; $error = ''; $dbError = false; $data = ['categories'=>[], 'products'=>[], 'available'=>[]];
        if ($start !== '' || $end !== '') {
            try { $dates=RentalDates::validate($start,$end); }
            catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
        }
        try { $data=Catalog::read($dates); }
        catch (Throwable $e) { error_log('Nggunung catalog read failed: ' . $e::class); $dbError=true; }
        $catalogBaseCount = count($data['products']);
        $products=array_values(array_filter($data['products'], static function(array $row) use($search,$category,$kind): bool {
            return ($kind==='' || $row['product_type']===$kind) && ($category==='' || (string)$row['category_id']===$category) && ($search==='' || stripos($row['name'].' '.($row['description']??''),$search)!==false);
        }));
        if ($dates !== null && $stockFilter === 'available') {
            $products = array_values(array_filter($products, static fn(array $item): bool =>
                (int)($data['available'][(int)$item['id']] ?? 0) > 0
            ));
        }
        usort($products, static function (array $a, array $b) use ($sort): int {
            $cmp = match ($sort) {
                'name_desc' => strcasecmp((string)$b['name'], (string)$a['name']),
                'price_asc' => ((int)$a['daily_price']) <=> ((int)$b['daily_price']),
                'price_desc' => ((int)$b['daily_price']) <=> ((int)$a['daily_price']),
                default => strcasecmp((string)$a['name'], (string)$b['name']),
            };
            return $cmp ?: ((int)$a['id'] <=> (int)$b['id']);
        });
        $context=array_filter(['start'=>$start,'end'=>$end,'q'=>$search,'kind'=>$kind,'category'=>$category,'sort'=>$sort,'stock'=>$stockFilter], static fn($v)=>$v!=='');
        View::render('catalog',array_replace($data,compact('start','end','dates','error','dbError','products','search','category','kind','context','sort','stockFilter','catalogBaseCount')+['title'=>'Sewa perlengkapan','page'=>'catalog']),$dbError?503:($error!==''?422:200));
    }
}
