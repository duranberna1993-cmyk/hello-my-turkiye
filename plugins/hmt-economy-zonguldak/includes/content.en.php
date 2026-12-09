<?php
if (!defined('ABSPATH')) {exit;}
function hmt_econ_hero_en(){
    $cover = hmt_econ_cover('en');
    ob_start(); ?>
<section class="hmt-econ-hero" lang="en" aria-label="Introduction to the Zonguldak economy and industry guide">
    <img class="hmt-econ-hero__photo" src="<?php echo esc_url($cover['url']); ?>" width="<?php echo (int) $cover['width']; ?>" height="<?php echo (int) $cover['height']; ?>" loading="eager" fetchpriority="high" decoding="async" alt="<?php echo esc_attr($cover['alt']); ?>">
    <div class="hmt-econ-hero__shade" aria-hidden="true"></div>
    <div class="hmt-econ-hero__content">
        <span class="hmt-econ-eyebrow">ZONGULDAK · ECONOMY &amp; PRODUCTION</span>
        <h2>Zonguldak Economy &amp; OSB</h2>
        <p class="hmt-econ-hero__claim">From coal to steel, from Filyos to the future.</p>
        <p class="hmt-econ-hero__intro">Explore Zonguldak’s production landscape with verified data, from hard-coal mining and the steel facilities of Karadeniz Ereğli to the OSBs of Çaycuma and the energy and logistics infrastructure of Filyos.</p>
        <nav class="hmt-econ-hero__actions" aria-label="Economy guide quick links">
            <a href="#hmt-econ-rakamlar">View official figures</a>
            <a href="#hmt-econ-osb" class="hmt-econ-hero__action--light">Explore the OSBs</a>
            <a href="#hmt-econ-kurumlar" class="hmt-econ-hero__action--ghost">Institution and chamber links</a>
        </nav>
    </div>
    <details class="hmt-econ-hero__license"><summary aria-label="Cover photograph information" title="Photograph information"><span aria-hidden="true">i</span></summary><p>Photo: <a href="https://commons.wikimedia.org/wiki/File:Erdemir_Demir.jpg" target="_blank" rel="noopener noreferrer">Dr. Blofeld</a> · <a href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a></p></details>
</section>
<?php return ob_get_clean();
}
function hmt_econ_article_en(){
    $district_economy=array(
        array('Central district','Mining and urban commerce','TTK facilities, public institutions and port connections stand out in the district’s business life. Its economy is not based on factory production alone.',array()),
        array('Karadeniz Ereğli','Iron, steel and related industries','Erdemir, metal processing, production supply and port connections form the foundation of a strong industrial network.',array(
            array('Karadeniz Ereğli OSB','IN OPERATION','An organised production area for iron, steel and related manufacturing industries.','https://www.zeosb.org.tr')
        )),
        array('Çaycuma','Manufacturing, Filyos and greenhouse agriculture','Industrial production combines with Filyos Port and energy logistics. Agriculture-based production in the greenhouse region is a separate investment area.',array(
            array('Çaycuma OSB','IN OPERATION','An organised production area for manufacturing and supply companies.','https://www.cayorsan.org.tr'),
            array('Çaycuma Greenhouse OSB','IN OPERATION','A specialised area distinct from factory OSBs; its first export to Europe was announced in 2026.','https://caycumaseraosb.org.tr/')
        )),
        array('Alaplı','Production and local commerce','Manufacturing and metal processing develop alongside local supply and trade.',array(
            array('Alaplı OSB','IN OPERATION','An existing organised industrial area; this does not mean every plot has an operating factory.','https://www.alapli.gov.tr/alapli-osb')
        )),
        array('Devrek','Workshops and local production','Devrek walking sticks, handicrafts, small production workshops, agriculture and district commerce stand out.',array()),
        array('Gökçebey','Ceramics and a new industrial area','Ceramic sanitaryware production through Çanakçılar/Creavit; the planned OSB is not yet an operating factory district.',array(
            array('Gökçebey OSB','PLANNING','Listed by OSBÜK at the planning stage; no operating factory or employment figure is claimed.','https://osbuk.org/view/osb/osbliste.php')
        )),
        array('Kilimli','Mining and energy','Hard-coal mining and related occupations are prominent parts of the district economy.',array()),
        array('Kozlu','Hard coal and services','Mining, together with trade and services connected to the provincial centre, shapes working life in the district.',array())
    );
    $chambers=array(
        array('Zonguldak Chamber of Commerce and Industry','CENTRAL DISTRICT · FILYOS VALLEY','The chamber keeps logistics centres, the free zone, greenhouse OSB and Industrial Site projects around Filyos on the agenda through investor meetings. These projects are at different stages and are not all completed facilities.','https://www.ztso.org.tr/ztsonun-girisimleriyle-uluslararasi-yatirim-temaslari-bati-karadenize-yayiliyor','https://www.ztso.org.tr/'),
        array('Karadeniz Ereğli Chamber of Commerce and Industry','EREĞLİ · IRON AND STEEL','The chamber is working on the establishment process and preliminary investor demand for the Aydınlar Iron and Steel Specialised OSB. Its 2026–2030 strategy highlights manufacturing competitiveness, exports and logistics.','https://www.ereglitso.org.tr/haber/2240-baskan-arslan-keles-gazeticilerle-bir-araya-geldi','https://www.ereglitso.org.tr/'),
        array('Çaycuma Chamber of Commerce and Industry','ÇAYCUMA · GREENHOUSES AND LOGISTICS','Following feasibility work prepared with BAKKA support, the 56-hectare Greenhouse OSB is one of the region’s agriculture-based industrial investments. The chamber also works on Filyos Valley and new investment areas.','https://www.caycumatso.org.tr/sera-osb','https://www.caycumatso.org.tr/'),
        array('Alaplı Chamber of Commerce and Industry','ALAPLI · OSB AND BOATBUILDING','The chamber supports the development of industrial investment in Alaplı OSB. Its reports also cover the needs of the wooden yacht and boatbuilding sector and work concerning production areas.','https://www.alaplitso.org.tr/','https://www.alaplitso.org.tr/'),
        array('Devrek Chamber of Commerce and Industry','DEVREK · INDUSTRIAL SITE','The chamber held an investor information meeting for the Modern Transformation Industrial Site in 2026. Its work also covers geographically indicated local products such as Devrek Kireni from a producer-branding perspective.','https://www.devrektso.org.tr/Haberler/tabid/7497/articleType/ArticleView/articleId/81554/Devrek-Modern-Donusum-Sanayi-Sitesinde-Bilgilendirme-Toplantisi-Gerceklestirildi.aspx','https://www.devrektso.org.tr/')
    );
    ob_start(); ?>
<div class="hmt-econ-editorial" id="hmt-econ-main" lang="en" role="region" aria-label="Detailed guide to the Zonguldak economy">
  <section class="hmt-econ-section hmt-econ-section--stats" id="hmt-econ-rakamlar" aria-labelledby="hmt-econ-stats-heading">
    <div class="hmt-econ-section-head"><span class="hmt-econ-kicker">WITH OFFICIAL DATA</span><h2 id="hmt-econ-stats-heading">Zonguldak industry in figures</h2><p>Understand the scale of Zonguldak’s industry through six key indicators.</p></div>
    <div class="hmt-econ-stats-grid" aria-label="Six industrial and economic indicators with their years">
      <article class="hmt-econ-stat"><strong>627</strong><span>Industrial enterprises</span><small>Industry register, 2021 · Ministry</small></article>
      <article class="hmt-econ-stat"><strong>36,160</strong><span>Industrial employees</span><small>Industry register, 2021 · Ministry</small></article>
      <article class="hmt-econ-stat"><strong>49.5%</strong><span>Share of industrial facilities in the region</span><small>2022 · Zonguldak / TR81 region</small></article>
      <article class="hmt-econ-stat"><strong>703,861 tonnes</strong><span>TTK annual production</span><small>Realised production, 2025 · TTK</small></article>
      <article class="hmt-econ-stat"><strong>TRY 215.2 billion</strong><span>Provincial GDP</span><small>Current prices, 2024 · TÜİK provincial bulletin</small></article>
      <article class="hmt-econ-stat"><strong>≈ 0.48%</strong><span>Share of Türkiye’s GDP</span><small>2024 · Province/country GDP ratio</small></article>
    </div>
    <p class="hmt-econ-fineprint hmt-econ-fineprint--short">The figures come from different official datasets covering 2021–2025; <strong>industrial enterprise</strong> and <strong>factory</strong> are not exactly the same definition. Each card shows the year of its figure.</p>
  </section>

  <section class="hmt-econ-section hmt-econ-section--district-economy" id="hmt-econ-osb" aria-labelledby="hmt-econ-osb-heading">
    <span id="hmt-econ-ilceler" class="hmt-econ-anchor" aria-hidden="true"></span>
    <div class="hmt-econ-section-head"><span class="hmt-econ-kicker">8 DISTRICTS · INDUSTRY AND TRADE</span><h2 id="hmt-econ-osb-heading">Districts, OSBs and production</h2><p>Explore the production areas and OSB links of the districts together, from mining and iron and steel to greenhouse agriculture and port services.</p></div>
    <div class="hmt-econ-district-economy-grid" aria-label="District economies and organised industrial zones">
    <?php foreach ($district_economy as $i=>$district): ?>
      <article class="hmt-econ-district-economy-card">
        <div class="hmt-econ-district-economy-card__head"><span class="hmt-econ-district-economy-card__number"><?php echo sprintf('%02d',$i+1); ?></span><div><h3><?php echo esc_html($district[0]); ?></h3><strong><?php echo esc_html($district[1]); ?></strong></div></div>
        <p><?php echo esc_html($district[2]); ?></p>
        <?php if (!empty($district[3])): ?><div class="hmt-econ-district-economy-card__osbs" aria-label="Organised industrial zones in the district">
          <?php foreach($district[3] as $zone): ?><div class="hmt-econ-district-economy-card__zone"><div><b><?php echo esc_html($zone[0]); ?></b><small class="<?php echo $zone[1]==='PLANNING'?'is-planning':'is-active'; ?>"><?php echo esc_html($zone[1]); ?></small></div><p><?php echo esc_html($zone[2]); ?></p><?php echo hmt_econ_out_link($zone[3], 'OSB information'); ?></div><?php endforeach; ?>
        </div><?php endif; ?>
      </article>
    <?php endforeach; ?>
    </div>
  </section>

  <section class="hmt-econ-section" id="hmt-econ-sanayi" aria-labelledby="hmt-econ-sanayi-heading">
    <div class="hmt-econ-section-head"><span class="hmt-econ-kicker">MINING · STEEL · CERAMICS</span><h2 id="hmt-econ-sanayi-heading">The backbone of Zonguldak’s production</h2><p>Get to know the institutions and factories that define the province’s economic identity, together with their production areas.</p></div>
    <div class="hmt-econ-company-grid" aria-label="Zonguldak industrial organisations">
      <article class="hmt-econ-company hmt-econ-company--photo"><img src="<?php echo esc_url(hmt_econ_editorial_photo(content_url('/uploads/2026/11/hmt-zonguldak-ekonomi-erdemir-baglik-kapi.jpg'),'zonguldak','ekonomi-erdemir-kapi')); ?>" loading="lazy" width="2272" height="1350" alt="Real photograph of the entrance and sign at Erdemir’s Bağlık Kapı factory in Karadeniz Ereğli"><div class="hmt-econ-company__inner"><span>PRIVATE COMPANY · KARADENİZ EREĞLİ</span><h3>Erdemir</h3><p>An integrated facility producing flat steel, plate and coated sheet. According to the company, its approximate annual capacity is <strong>4 million tonnes of crude steel</strong> and <strong>5 million tonnes of finished products</strong>.</p><?php echo hmt_econ_out_link('https://www.erdemir.com.tr/kurumsal/kurumsal-alt-sayfa','Erdemir official website'); ?><small class="hmt-econ-company__credit">Photo: <a href="https://commons.wikimedia.org/wiki/File:Erdemir_-_panoramio.jpg" target="_blank" rel="noopener noreferrer">Allen Turner</a> · <a href="https://creativecommons.org/licenses/by-sa/3.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a></small></div></article>
      <article class="hmt-econ-company"><span>PUBLIC ECONOMIC ENTERPRISE · ZONGULDAK</span><h3>Turkish Hard Coal Enterprise (TTK)</h3><p>A long-established public institution in production and mining operations in the hard-coal basin. TTK reports <strong>2025 production of 703,861 tonnes</strong>.</p><?php echo hmt_econ_out_link('https://www.taskomuru.gov.tr/ttk/yillik-uretim/08/','TTK production data'); ?></article>
      <article class="hmt-econ-company"><span>PRIVATE COMPANY · KARADENİZ EREĞLİ</span><h3>Tatmetal Steel</h3><p>Produces cold-rolled, galvanised and painted flat steel. The company’s corporate statement cites an annual capacity <strong>exceeding 1.5 million tonnes</strong>.</p><?php echo hmt_econ_out_link('https://www.tatmetal.com/tr/kurumsal/hakkimizda','Tatmetal official website'); ?></article>
      <article class="hmt-econ-company"><span>PRIVATE COMPANY · GÖKÇEBEY</span><h3>Çanakçılar / Creavit</h3><p>Operates in ceramic sanitaryware and bathroom products through its production facility in Gökçebey. Information about the Devrek production facility can be reviewed on the company’s own page.</p><?php echo hmt_econ_out_link('https://www.creavit.com.tr/iletisim/','Creavit official website'); ?></article>
    </div>
    <p class="hmt-econ-fineprint">Capacity is not realised annual production. Private companies are not presented as public factories; TTK is a public institution.</p>
  </section>

  <section class="hmt-econ-section hmt-econ-story" id="hmt-econ-filyos" aria-labelledby="hmt-econ-filyos-heading">
    <div class="hmt-econ-story__text"><span class="hmt-econ-kicker">A GATEWAY TO THE BLACK SEA</span><h2 id="hmt-econ-filyos-heading">Filyos: port, energy and logistics</h2>
    <p>Filyos Port in Çaycuma entered service in 2021. The landing of Black Sea natural gas and energy facilities strengthen the region’s logistics role. We do not assume that every part of the port is open to commercial cargo; the TPAO usage arrangement and new projects should be followed through official sources.</p>
    <div class="hmt-econ-actions"><?php echo hmt_econ_out_link('https://aygm.uab.gov.tr/projeler/filyos-limani/','Official Filyos Port project and images'); ?><?php echo hmt_econ_out_link('https://bakka.gov.tr/bolgemiz/bati-karadeniz/sanayisiyle-bati-karadeniz','Filyos Industrial District information'); ?></div>
    </div><figure class="hmt-econ-story__media"><img src="<?php echo esc_url(hmt_econ_editorial_photo(content_url('/uploads/2026/11/hmt-zonguldak-ekonomi-ttk-liman-gercek-fotograf-scaled.jpg'),'zonguldak','ekonomi-ttk-liman')); ?>" width="2560" height="1700" loading="lazy" alt="Real photograph of Zonguldak’s historic industrial port; it is not Filyos Port"><figcaption>Historic Zonguldak Port (not Filyos) · <a href="https://commons.wikimedia.org/wiki/File:Zonguldak_harbour_area_7904.jpg" target="_blank" rel="noopener noreferrer">Dosseman</a> · <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 4.0</a></figcaption></figure>
  </section>

  <section class="hmt-econ-section" id="hmt-econ-istihdam" aria-labelledby="hmt-econ-istihdam-heading"><div class="hmt-econ-section-head"><span class="hmt-econ-kicker">WHICH SECTORS STAND OUT?</span><h2 id="hmt-econ-istihdam-heading">Manufacturing carries the greatest weight in industrial employment</h2><p>Distribution of the 36,160 registered industrial employees reported in the Ministry of Industry and Technology’s 2021 provincial industry report:</p></div>
    <div class="hmt-econ-bars" role="group" aria-label="Distribution of industrial employees in 2021">
      <div><div class="hmt-econ-bar__label"><strong>Manufacturing</strong><span>24,441 people · 67.59%</span></div><div class="hmt-econ-bar__track"><i style="width:67.59%"></i></div></div>
      <div><div class="hmt-econ-bar__label"><strong>Mining</strong><span>10,129 people · 28.01%</span></div><div class="hmt-econ-bar__track"><i style="width:28.01%"></i></div></div>
      <div><div class="hmt-econ-bar__label"><strong>Energy</strong><span>1,590 people · 4.40%</span></div><div class="hmt-econ-bar__track"><i style="width:4.4%"></i></div></div>
    </div>
    <p class="hmt-econ-fineprint"><strong>2021 industrial employees</strong> are the basis; this is not the distribution of all employment in the province.</p>
  </section>

  <section class="hmt-econ-section hmt-econ-section--chambers" id="hmt-econ-kurumlar" aria-labelledby="hmt-econ-kurumlar-heading">
    <div class="hmt-econ-section-head"><span class="hmt-econ-kicker">PRACTICAL WORK FOR INDUSTRY</span><h2 id="hmt-econ-kurumlar-heading">Chambers of commerce and industry</h2><p>Explore the work of five chambers beyond contact details, including their activities for investment, industrial land and local production.</p></div>
    <div class="hmt-econ-chambers" aria-label="Practical projects of the five chambers of commerce and industry">
      <?php foreach($chambers as $ch): ?>
      <article class="hmt-econ-chamber"><span class="hmt-econ-chamber__region"><?php echo esc_html($ch[1]); ?></span><h3><?php echo esc_html($ch[0]); ?></h3><p><?php echo esc_html($ch[2]); ?></p><nav class="hmt-econ-chamber__links" aria-label="<?php echo esc_attr($ch[0]); ?> links"><?php echo hmt_econ_out_link($ch[3],'View project'); ?><?php echo hmt_econ_out_link($ch[4],'Chamber website','hmt-econ-link hmt-econ-link--outline'); ?></nav></article>
      <?php endforeach; ?>
    </div>
    <div class="hmt-econ-support"><div><span class="hmt-econ-kicker">REACH THE RIGHT INSTITUTION</span><h3>Official gateways for investment and business</h3><p>Check the current conditions published by the institution responsible for each support programme or application.</p></div><nav aria-label="Investment and business application institutions">
      <?php echo hmt_econ_out_link('https://bakka.gov.tr/','BAKKA · Investment consultancy'); ?>
      <?php echo hmt_econ_out_link('https://www.kosgeb.gov.tr/','KOSGEB · SME support'); ?>
      <?php echo hmt_econ_out_link('https://www.iskur.gov.tr/','İŞKUR · Employment and vocational training'); ?>
      <?php echo hmt_econ_out_link('https://osbuk.org/view/osb/osbliste.php','OSBÜK · OSB contacts'); ?>
    </nav></div>
  </section>

  <section class="hmt-econ-section hmt-econ-section--actions" id="hmt-econ-sss" aria-labelledby="hmt-econ-sss-heading"><div class="hmt-econ-section-head"><span class="hmt-econ-kicker">LINKS THAT MAKE YOUR WORK EASIER</span><h2 id="hmt-econ-sss-heading">Where should you start for production, employment and investment?</h2><p>Instead of repeating factory and employment figures, choose the official institution that matches your needs.</p></div><div class="hmt-econ-faq hmt-econ-action-grid">
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">01 · EMPLOYMENT</span><h3>Looking for a job vacancy or vocational training?</h3><p>Follow current vacancies, on-the-job training and career counselling services through İŞKUR.</p><?php echo hmt_econ_out_link('https://www.iskur.gov.tr/','İŞKUR official website'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">02 · ENTREPRENEURSHIP</span><h3>Want to establish an SME or grow your business?</h3><p>Review the scope and current application conditions of entrepreneurship, capacity development and business support from KOSGEB.</p><?php echo hmt_econ_out_link('https://www.kosgeb.gov.tr/','KOSGEB support programmes'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">03 · INVESTMENT LOCATION</span><h3>Researching a factory site in an OSB?</h3><p>Contact the relevant OSB administration for allocatable plots and infrastructure information; check the district’s status in the OSBÜK list.</p><?php echo hmt_econ_out_link('https://osbuk.org/view/osb/osbliste.php','OSB and contact information'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">04 · REGIONAL INVESTMENT</span><h3>Planning a project around Filyos?</h3><p>Research port, logistics, production and investment opportunities through BAKKA’s regional analyses and support programmes.</p><?php echo hmt_econ_out_link('https://bakka.gov.tr/','BAKKA investment information'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">05 · FOREIGN MARKET</span><h3>Want to take your products to export markets?</h3><p>Start with Ministry of Trade resources for export procedures, market research and support programmes; consult the relevant chamber of commerce.</p><?php echo hmt_econ_out_link('https://www.ticaret.gov.tr/','Ministry of Trade'); ?></article>
    <article class="hmt-econ-action"><span class="hmt-econ-action__num">06 · LOCAL BRAND</span><h3>Considering a trademark or geographical indication for your product?</h3><p>Access the Turkish Patent and Trademark Office’s guides for trademark, design and geographical indication applications.</p><?php echo hmt_econ_out_link('https://www.turkpatent.gov.tr/','TÜRKPATENT applications'); ?></article>
  </div></section>

</div>
<?php return ob_get_clean();
}
