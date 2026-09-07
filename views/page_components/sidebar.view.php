<style>
    .head-section-title-span{
        margin-left: 0.7rem !important;
        font-size: 0.9rem;
    }

    .first-submenu{
        padding-inline-start: 0px !important;
    }

    .first-submenu,
    .first-submenu * {
        font-size: 0.9rem !important;
    }

    .second-submenu{
        padding-inline-start: 20px !important;
    }

    .disabled-sidebar-item > a {
        pointer-events: none;
        opacity: 0.6;
        background: lightgrey;
        cursor: not-allowed;
    }
</style>

<div id="sidebar" class="active">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header">
            <div class="d-flex justify-content-center">
                <div class="logo">
                    <a href="<?=ROOT?>/Statistic/sales" ><img class="mx-auto" style="width: 150px; height: 150px;" src="<?= SHARED_FILES_URL ?>/franchise-images/sidebar-logo.jpg" alt="Logo" srcset=""></a>
                </div>
            </div>
        </div>
        <div class="sidebar-menu">
            <ul class="menu">

                <li class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-graph-line"></i>
                        <span class="head-section-title-span"><?=$translations['sales_analysis']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['time_ranges']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Statistic/sales"><?=$translations['today']?></a>
                                </li>
                                <li class="submenu-item  disabled-sidebar-item">
                                    <a href="<?=ROOT?>/Statistic/sales"><?=$translations['current_month']?></a>
                                </li>
                                <li class="submenu-item  disabled-sidebar-item">
                                    <a href="<?=ROOT?>/Statistic/sales"><?=$translations['selected_range']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['analysis']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Analysis/sales/effectiveness"><?=$translations['sales_effectiveness']?></a>
                                </li>
                                <li class="submenu-item disabled-sidebar-item">
                                    <a href="<?=ROOT?>/Statistic/sales"><?=$translations['bep']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item has-sub disabled-sidebar-item">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['trends']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Statistic/sales"><?=$translations['comparisons']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Statistic/sales"><?=$translations['top_products']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>


                <li class="sidebar-item has-sub ">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-document"></i>
                        <span class="head-section-title-span"><?=$translations['reports']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['sales_reports']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/reports/sales/daily"><?=$translations['daily']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/reports/sales/monthly"><?=$translations['monthly']?></a>
                                </li>
                                <li class="submenu-item disabled-sidebar-item">
                                    <a href="<?=ROOT?>/Statistic/sales"><?=$translations['custom_report']?></a>
                                </li>
                                <li class="submenu-item">
                                    <a href="<?=ROOT?>/Report/sales/marge"><?=$translations['sales_and_margin']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>


                <li class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-gear"></i>
                        <span class="head-section-title-span"><?=$translations['work_organization']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['staff']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Employee/manage/list"><?=$translations['employee']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Employee/schedule">
                                        <span><?=$translations['schedule']?></span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>


                <li class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-meter"></i>
                        <span class="head-section-title-span"><?=$translations['prices_and_promotions']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['prices']?></span>
                            </a>
                            <ul class="submenu  second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['product_prices']?></a>
                                </li>
                                <li class="submenu-item disabled-sidebar-item">
                                    <a href="<?=ROOT?>/ClientOrder/orders/unpicked"><?=$translations['material_prices']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item has-sub disabled-sidebar-item">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['promotions']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['manage']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/ClientOrder/orders/unpicked"><?=$translations['planning']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>

                <li class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-cutlery"></i>
                        <span class="head-section-title-span"><?=$translations['product_management']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['product']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/recipes"><?=$translations['recipe']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/subrecipes"><?=$translations['subrecipes']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/products"><?=$translations['manage']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item has-sub disabled-sidebar-item">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['stocktaking']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['manage']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/ClientOrder/orders/unpicked"><?=$translations['generate_report']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item  has-sub disabled-sidebar-item">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['production']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['production_planning']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/ClientOrder/orders/unpicked"><?=$translations['raw_material_consumption']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>

                <li class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-cutlery"></i>
                        <span class="head-section-title-span"><?=$translations['raw_materials_management']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['supplier']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/material-suppliers"><?=$translations['manage']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['orders']?></span>
                            </a>
                            <ul class="submenu second-submenu">
<!--                                <li class="submenu-item ">-->
<!--                                    <a href="--><?php //=ROOT?><!--/materials/requisitions/new">--><?php //=$translations['requisition_list']?><!--</a>-->
<!--                                </li>-->
<!--                                <li class="submenu-item">-->
<!--                                    <a href="--><?php //=ROOT?><!--/materials/requisitions">--><?php //=$translations['generated_requisition_lists']?><!--</a>-->
<!--                                </li>-->
                                 <li class="submenu-item">
                                    <a href="<?=ROOT?>/material-orders/pending"><?=$translations['overview']?></a>
                                </li>
                                <li class="submenu-item  disabled-sidebar-item">
                                    <a href="<?=ROOT?>/material-orders/completed"><?=$translations['realised_orders']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['raw_materials']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/materials"><?=$translations['overview']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['stocktaking']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item  disabled-sidebar-item">
                                    <a href="<?=ROOT?>/stocktakings/manual"><?=$translations['manual_stocktaking']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/stocktakings/scanner"><?=$translations['scanner_stocktaking']?></a>
                                </li>
                                <li class="submenu-item">
                                    <a href="<?=ROOT?>/stocktakings/history"><?=$translations['stocktaking_history']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['inventory']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Inventory/material"><?=$translations['overview']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>


                <li class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-user"></i>
                        <span class="head-section-title-span"><?=$translations['client']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="submenu-item ">
                            <a href="<?=ROOT?>/transactions"><?=$translations['transactions']?></a>
                        </li>
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['client']?></span>
                            </a>
                            <ul class="submenu ">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Client/b2b"><?=$translations['b2b']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Client/b2c"><?=$translations['b2c']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['invoices']?></span>
                            </a>
                            <ul class="submenu ">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Document/invoice/pending"><?=$translations['pending']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/invoices/generated"><?=$translations['generated']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Document/invoice/unpaid"><?=$translations['unpaid']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Document/deferral/pending"><?=$translations['deferral']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Document/invoice/overview"><?=$translations['overview']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item  has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['offer']?></span>
                            </a>
                            <ul class="submenu ">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Offer/manage"><?=$translations['manage']?></a>
                                </li>
                            </ul>
                        </li>


                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['orders']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/client-orders"><?=$translations['manage']?></a>
                                </li>
                            </ul>
                        </li>


                        <li class="sidebar-item has-sub disabled-sidebar-item">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['documents']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['invoices']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['order_list']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>


                <li class="sidebar-item has-sub disabled-sidebar-item">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-to-do"></i>
                        <span class="head-section-title-span"><?=$translations['tasks']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <a href="<?=ROOT?>/Product/pricing" class='sidebar-link'>
                            <span><?=$translations['manage']?></span>
                        </a>
                        <a href="<?=ROOT?>/Product/pricing" class='sidebar-link'>
                            <span><?=$translations['commission']?></span>
                        </a>
                    </ul>
                </li>


                <li class="sidebar-item has-sub disabled-sidebar-item">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary '>
                        <i class="icon dripicons-graduation"></i>
                        <span class="head-section-title-span"><?=$translations['training']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['materials']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['pdf_links']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['documents']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['product_cards']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['subrecipe_cards']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>

                <li class="sidebar-item has-sub disabled-sidebar-item">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary' disabled>
                        <i class="icon dripicons-rocket"></i>
                        <span class="head-section-title-span"><?=$translations['marketing']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['campaigns']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['table']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['links']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>

                <li class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-mail"></i>
                        <span class="head-section-title-span"><?=$translations['email']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="submenu-item disabled-sidebar-item">
                            <a href="<?=ROOT?>/email"><?=$translations['email']?></a>
                        </li>
                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['email_templates']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/email-templates/invoice"><?=$translations['invoice_template']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/email-templates/offer"><?=$translations['offer_template']?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?= ROOT ?>/email-templates/material-order"><?= $translations['order_template'] ?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?= ROOT ?>/email-templates/soft-payment-reminder"><?= $translations['soft_payment_reminders_template'] ?></a>
                                </li>
                                <li class="submenu-item ">
                                    <a href="<?= ROOT ?>/email-templates/hard-payment-reminder"><?= $translations['hard_payment_reminders_template'] ?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>

                <li class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link border-bottom border-end border-primary'>
                        <i class="icon dripicons-home"></i>
                        <span class="head-section-title-span"><?=$translations['shop']?></span>
                    </a>
                    <ul class="submenu first-submenu">
                        <li class="sidebar-item has-sub disabled-sidebar-item">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['basic_data']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['information']?></a>
                                </li>
                            </ul>
                        </li>
                        <li class="sidebar-item has-sub">
                            <a href="#" class='sidebar-link'>
                                <span><?=$translations['costs']?></span>
                            </a>
                            <ul class="submenu second-submenu">
                                <li class="submenu-item ">
                                    <a href="<?=ROOT?>/Shop/maintenance"><?=$translations['shop_maintenance']?></a>
                                </li>
                                <li class="submenu-item disabled-sidebar-item">
                                    <a href="<?=ROOT?>/Product/pricing"><?=$translations['cost_history']?></a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </li>


                <!--                <li class="sidebar-item">-->
<!--                    <a href="--><?//=ROOT?><!--/Franchise/shift" class='sidebar-link'>-->
<!--                        <i class="icon dripicons-toggles"></i>-->
<!--                        <span>CODE:Shift</span>-->
<!--                    </a>-->
<!--                </li>-->

<!--                <li class="sidebar-title border-bottom">--><?//=$translations['crm']?><!--</li>-->
                <!--                <li class="sidebar-item">-->
                <!--                    <a href="--><?//=ROOT?><!--/userFranchiseeShop" class='sidebar-link'>-->
                <!--                        <i class="icon dripicons-toggles"></i>-->
                <!--                        <span>--><?//=$lang['manage']?><!--</span>-->
                <!--                    </a>-->
                <!--                </li>-->


<!---->
<!--                <li class="sidebar-item  has-sub">-->
<!--                    <a href="#" class='sidebar-link'>-->
<!--                        <i class="icon dripicons-briefcase"></i>-->
<!--                        <span>--><?//=$translations['email_template']?><!--</span>-->
<!--                    </a>-->
<!--                    <ul class="submenu ">-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/Email/templates/invoice">--><?//=$translations['invoice']?><!--</a>-->
<!--                        </li>-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/Email/templates/reminder">--><?//=$translations['payment_reminder']?><!--</a>-->
<!--                        </li>-->
<!--                    </ul>-->
<!--                </li>-->
<!---->
<!--                <li class="sidebar-title border-bottom">--><?//=$translations['sales']?><!--</li>-->


<!--                <li class="sidebar-item">-->
<!--                    <a href="--><?//=ROOT?><!--/Sales/transactions" class='sidebar-link'>-->
<!--                        <i class="icon dripicons-toggles"></i>-->
<!--                        <span>--><?//=$translations['transactions']?><!--</span>-->
<!--                    </a>-->
<!--                </li>-->
<!---->
<!--                <li class="sidebar-item  has-sub">-->
<!--                    <a href="#" class='sidebar-link'>-->
<!--                        <i class="icon dripicons-briefcase"></i>-->
<!--                        <span>--><?//=$translations['client_orders']?><!--</span>-->
<!--                    </a>-->
<!--                    <ul class="submenu ">-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/ClientOrder/orders">--><?//=$translations['orders']?><!--</a>-->
<!--                        </li>-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/ClientOrder/orders/unpicked">--><?//=$translations['unpicked']?><!--</a>-->
<!--                        </li>-->
<!--                    </ul>-->
<!--                </li>-->

<!--                <li class="sidebar-title border-bottom">--><?//=$translations['documents']?><!--</li>-->
<!---->
<!--                <li class="sidebar-item  has-sub">-->
<!--                    <a href="#" class='sidebar-link'>-->
<!--                        <i class="icon dripicons-briefcase"></i>-->
<!--                        <span>--><?//=$translations['invoices']?><!--</span>-->
<!--                    </a>-->
<!--                    <ul class="submenu ">-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/Document/invoices/pending">--><?//=$translations['pending']?><!--</a>-->
<!--                        </li>-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/Document/invoices/generated">--><?//=$translations['generated']?><!--</a>-->
<!--                        </li>-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/Document/invoices/unpaid">--><?//=$translations['unpaid']?><!--</a>-->
<!--                        </li>-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/Document/deferrals/pending">--><?//=$translations['deferral']?><!--</a>-->
<!--                        </li>-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/Document/invoices/overview">--><?//=$translations['overview']?><!--</a>-->
<!--                        </li>-->
<!--                    </ul>-->
<!--                </li>-->

<!--                <li class="sidebar-item  has-sub">-->
<!--                    <a href="#" class='sidebar-link'>-->
<!--                        <i class="icon dripicons-briefcase"></i>-->
<!--                        <span>--><?//=$translations['doc_x']?><!--</span>-->
<!--                    </a>-->
<!--                    <ul class="submenu ">-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/Document/docx/generate">--><?//=$translations['generate']?><!--</a>-->
<!--                        </li>-->
<!--                    </ul>-->
<!--                </li>-->


<!---->
<!--                <li class="sidebar-title border-bottom">--><?//=$translations['inventory']?><!--</li>-->
<!---->
<!--                <li class="sidebar-item">-->
<!--                    <a href="--><?//=ROOT?><!--/Inventory/product/update" class='sidebar-link'>-->
<!--                        <i class="icon dripicons-toggles"></i>-->
<!--                        <span>--><?//=$translations['product']?><!--</span>-->
<!--                    </a>-->
<!--                </li>-->

<!--                <li class="sidebar-item  has-sub">-->
<!--                    <a href="#" class='sidebar-link'>-->
<!--                        <i class="icon dripicons-briefcase"></i>-->
<!--                        <span>--><?//=$translations['material']?><!--</span>-->
<!--                    </a>-->
<!--                    <ul class="submenu ">-->
<!--                        <li class="submenu-item ">-->
<!--                            <a href="--><?//=ROOT?><!--/user/Product/pricing">--><?//=$translations['product_price']?><!--</a>-->
<!--                        </li>-->
<!--                    </ul>-->
<!--                </li>-->











            </ul>
        </div>
        <button class="sidebar-toggler btn x"><i data-feather="x"></i></button>
    </div>
</div>
