<?php
/**
 * Türkiye İl ve İlçe Verileri Sınıfı
 */
class SchoolForm_LocationData {
    
    /**
     * Türkiye'nin tüm illeri
     */
    public static function get_provinces() {
        return array(
            '01' => 'Adana',
            '02' => 'Adıyaman',
            '03' => 'Afyonkarahisar',
            '04' => 'Ağrı',
            '05' => 'Amasya',
            '06' => 'Ankara',
            '07' => 'Antalya',
            '08' => 'Artvin',
            '09' => 'Aydın',
            '10' => 'Balıkesir',
            '11' => 'Bilecik',
            '12' => 'Bingöl',
            '13' => 'Bitlis',
            '14' => 'Bolu',
            '15' => 'Burdur',
            '16' => 'Bursa',
            '17' => 'Çanakkale',
            '18' => 'Çankırı',
            '19' => 'Çorum',
            '20' => 'Denizli',
            '21' => 'Diyarbakır',
            '22' => 'Edirne',
            '23' => 'Elazığ',
            '24' => 'Erzincan',
            '25' => 'Erzurum',
            '26' => 'Eskişehir',
            '27' => 'Gaziantep',
            '28' => 'Giresun',
            '29' => 'Gümüşhane',
            '30' => 'Hakkâri',
            '31' => 'Hatay',
            '32' => 'Isparta',
            '33' => 'Mersin',
            '34' => 'İstanbul',
            '35' => 'İzmir',
            '36' => 'Kars',
            '37' => 'Kastamonu',
            '38' => 'Kayseri',
            '39' => 'Kırklareli',
            '40' => 'Kırşehir',
            '41' => 'Kocaeli',
            '42' => 'Konya',
            '43' => 'Kütahya',
            '44' => 'Malatya',
            '45' => 'Manisa',
            '46' => 'Kahramanmaraş',
            '47' => 'Mardin',
            '48' => 'Muğla',
            '49' => 'Muş',
            '50' => 'Nevşehir',
            '51' => 'Niğde',
            '52' => 'Ordu',
            '53' => 'Rize',
            '54' => 'Sakarya',
            '55' => 'Samsun',
            '56' => 'Siirt',
            '57' => 'Sinop',
            '58' => 'Sivas',
            '59' => 'Tekirdağ',
            '60' => 'Tokat',
            '61' => 'Trabzon',
            '62' => 'Tunceli',
            '63' => 'Şanlıurfa',
            '64' => 'Uşak',
            '65' => 'Van',
            '66' => 'Yozgat',
            '67' => 'Zonguldak',
            '68' => 'Aksaray',
            '69' => 'Bayburt',
            '70' => 'Karaman',
            '71' => 'Kırıkkale',
            '72' => 'Batman',
            '73' => 'Şırnak',
            '74' => 'Bartın',
            '75' => 'Ardahan',
            '76' => 'Iğdır',
            '77' => 'Yalova',
            '78' => 'Karabük',
            '79' => 'Kilis',
            '80' => 'Osmaniye',
            '81' => 'Düzce'
        );
    }
    
    /**
     * İllere göre ilçeleri getir - Türkiye'nin tüm 81 ili için eksiksiz liste
     */
    public static function get_districts() {
        return array(
            'Adana' => array(
                'Aladağ', 'Ceyhan', 'Çukurova', 'Feke', 'İmamoğlu', 'Karaisalı',
                'Karataş', 'Kozan', 'Pozantı', 'Saimbeyli', 'Sarıçam', 'Seyhan',
                'Tufanbeyli', 'Yumurtalık', 'Yüreğir'
            ),
            'Adıyaman' => array(
                'Besni', 'Çelikhan', 'Gerger', 'Gölbaşı', 'Kahta', 'Merkez',
                'Samsat', 'Sincik', 'Tut'
            ),
            'Afyonkarahisar' => array(
                'Başmakçı', 'Bayat', 'Bolvadin', 'Çay', 'Çobanlar', 'Dazkırı',
                'Dinar', 'Emirdağ', 'Evciler', 'Hocalar', 'İhsaniye', 'İscehisar',
                'Kızılören', 'Merkez', 'Sandıklı', 'Sinanpaşa', 'Sultandağı', 'Şuhut'
            ),
            'Ağrı' => array(
                'Diyadin', 'Doğubayazıt', 'Eleşkirt', 'Hamur', 'Merkez',
                'Patnos', 'Taşlıçay', 'Tutak'
            ),
            'Amasya' => array(
                'Göynücek', 'Gümüşhacıköy', 'Hamamözü', 'Merkez', 'Merzifon',
                'Suluova', 'Taşova'
            ),
            'Ankara' => array(
                'Akyurt', 'Altındağ', 'Ayaş', 'Bala', 'Beypazarı', 'Çamlıdere',
                'Çankaya', 'Çubuk', 'Elmadağ', 'Etimesgut', 'Evren', 'Gölbaşı',
                'Güdül', 'Haymana', 'Kahramankazan', 'Kalecik', 'Keçiören', 'Kızılcahamam',
                'Mamak', 'Nallıhan', 'Polatlı', 'Pursaklar', 'Sincan', 'Şereflikoçhisar',
                'Yenimahalle'
            ),
            'Antalya' => array(
                'Akseki', 'Aksu', 'Alanya', 'Demre', 'Döşemealtı', 'Elmalı',
                'Finike', 'Gazipaşa', 'Gündoğmuş', 'İbradı', 'Kaş', 'Kemer',
                'Kepez', 'Konyaaltı', 'Korkuteli', 'Kumluca', 'Manavgat', 'Muratpaşa',
                'Serik'
            ),
            'Artvin' => array(
                'Ardanuç', 'Arhavi', 'Borçka', 'Hopa', 'Merkez', 'Murgul',
                'Şavşat', 'Yusufeli'
            ),
            'Aydın' => array(
                'Bozdoğan', 'Buharkent', 'Çine', 'Didim', 'Efeler', 'Germencik',
                'İncirliova', 'Karacasu', 'Karpuzlu', 'Koçarlı', 'Köşk', 'Kuşadası',
                'Kuyucak', 'Nazilli', 'Söke', 'Sultanhisar', 'Yenipazar'
            ),
            'Balıkesir' => array(
                'Altıeylül', 'Ayvalık', 'Balya', 'Bandırma', 'Bigadiç', 'Burhaniye',
                'Dursunbey', 'Edremit', 'Erdek', 'Gömeç', 'Gönen', 'Havran',
                'İvrindi', 'Karesi', 'Kepsut', 'Manyas', 'Marmara', 'Savaştepe',
                'Sındırgı', 'Susurluk'
            ),
            'Bilecik' => array(
                'Bozüyük', 'Gölpazarı', 'İnhisar', 'Merkez', 'Osmaneli',
                'Pazaryeri', 'Söğüt', 'Yenipazar'
            ),
            'Bingöl' => array(
                'Adaklı', 'Genç', 'Karlıova', 'Kiğı', 'Merkez', 'Solhan',
                'Yayladere', 'Yedisu'
            ),
            'Bitlis' => array(
                'Adilcevaz', 'Ahlat', 'Güroymak', 'Hizan', 'Merkez', 'Mutki',
                'Tatvan'
            ),
            'Bolu' => array(
                'Dörtdivan', 'Gerede', 'Göynük', 'Kıbrıscık', 'Mengen', 'Merkez',
                'Mudurnu', 'Seben', 'Yeniçağa'
            ),
            'Burdur' => array(
                'Ağlasun', 'Altınyayla', 'Bucak', 'Çavdır', 'Çeltikçi', 'Gölhisar',
                'Karamanlı', 'Kemer', 'Merkez', 'Tefenni', 'Yeşilova'
            ),
            'Bursa' => array(
                'Büyükorhan', 'Gemlik', 'Gürsu', 'Harmancık', 'İnegöl', 'İznik',
                'Karacabey', 'Keles', 'Kestel', 'Mudanya', 'Mustafakemalpaşa', 'Nilüfer',
                'Orhaneli', 'Orhangazi', 'Osmangazi', 'Yenişehir', 'Yıldırım'
            ),
            'Çanakkale' => array(
                'Ayvacık', 'Bayramiç', 'Biga', 'Bozcaada', 'Çan', 'Eceabat',
                'Ezine', 'Gelibolu', 'Gökçeada', 'Lapseki', 'Merkez', 'Yenice'
            ),
            'Çankırı' => array(
                'Atkaracalar', 'Bayramören', 'Çerkeş', 'Eldivan', 'Ilgaz', 'Kızılırmak',
                'Korgun', 'Kurşunlu', 'Merkez', 'Orta', 'Şabanözü', 'Yapraklı'
            ),
            'Çorum' => array(
                'Alaca', 'Bayat', 'Boğazkale', 'Dodurga', 'İskilip', 'Kargı',
                'Laçin', 'Mecitözü', 'Merkez', 'Oğuzlar', 'Ortaköy', 'Osmancık',
                'Sungurlu', 'Uğurludağ'
            ),
            'Denizli' => array(
                'Acıpayam', 'Babadağ', 'Baklan', 'Bekilli', 'Beyağaç', 'Bozkurt',
                'Buldan', 'Çal', 'Çameli', 'Çardak', 'Çivril', 'Güney',
                'Honaz', 'Kale', 'Merkezefendi', 'Pamukkale', 'Sarayköy', 'Serinhisar',
                'Tavas'
            ),
            'Diyarbakır' => array(
                'Bağlar', 'Bismil', 'Çermik', 'Çınar', 'Çüngüş', 'Dicle',
                'Eğil', 'Ergani', 'Hani', 'Hazro', 'Kayapınar', 'Kocaköy',
                'Kulp', 'Lice', 'Silvan', 'Sur', 'Yenişehir'
            ),
            'Edirne' => array(
                'Enez', 'Havsa', 'İpsala', 'Keşan', 'Lalapaşa', 'Merkez',
                'Meriç', 'Süloğlu', 'Uzunköprü'
            ),
            'Elazığ' => array(
                'Ağın', 'Alacakaya', 'Arıcak', 'Baskil', 'Karakoçan', 'Keban',
                'Kovancılar', 'Maden', 'Merkez', 'Palu', 'Sivrice'
            ),
            'Erzincan' => array(
                'Çayırlı', 'İliç', 'Kemah', 'Kemaliye', 'Merkez', 'Otlukbeli',
                'Refahiye', 'Tercan', 'Üzümlü'
            ),
            'Erzurum' => array(
                'Aşkale', 'Aziziye', 'Çat', 'Hınıs', 'Horasan', 'İspir',
                'Karaçoban', 'Karayazı', 'Köprüköy', 'Narman', 'Oltu', 'Olur',
                'Palandöken', 'Pasinler', 'Pazaryolu', 'Şenkaya', 'Tekman', 'Tortum',
                'Uzundere', 'Yakutiye'
            ),
            'Eskişehir' => array(
                'Alpu', 'Beylikova', 'Çifteler', 'Günyüzü', 'Han', 'İnönü',
                'Mahmudiye', 'Mihalgazi', 'Mihalıççık', 'Odunpazarı', 'Sarıcakaya', 'Seyitgazi',
                'Sivrihisar', 'Tepebaşı'
            ),
            'Gaziantep' => array(
                'Araban', 'İslahiye', 'Karkamış', 'Nizip', 'Nurdağı', 'Oğuzeli',
                'Şahinbey', 'Şehitkamil', 'Yavuzeli'
            ),
            'Giresun' => array(
                'Alucra', 'Bulancak', 'Çamoluk', 'Çanakçı', 'Dereli', 'Doğankent',
                'Espiye', 'Eynesil', 'Görele', 'Güce', 'Keşap', 'Merkez',
                'Piraziz', 'Şebinkarahisar', 'Tirebolu', 'Yağlıdere'
            ),
            'Gümüşhane' => array(
                'Kelkit', 'Köse', 'Kürtün', 'Merkez', 'Şiran', 'Torul'
            ),
            'Hakkâri' => array(
                'Çukurca', 'Derecik', 'Merkez', 'Şemdinli', 'Yüksekova'
            ),
            'Hatay' => array(
                'Altınözü', 'Antakya', 'Arsuz', 'Belen', 'Defne', 'Dörtyol',
                'Erzin', 'Hassa', 'İskenderun', 'Kırıkhan', 'Kumlu', 'Payas',
                'Reyhanlı', 'Samandağ', 'Yayladağı'
            ),
            'Isparta' => array(
                'Aksu', 'Atabey', 'Eğirdir', 'Gelendost', 'Gönen', 'Keçiborlu',
                'Merkez', 'Senirkent', 'Sütçüler', 'Şarkikaraağaç', 'Uluborlu', 'Yalvaç',
                'Yenişarbademli'
            ),
            'Mersin' => array(
                'Akdeniz', 'Anamur', 'Aydıncık', 'Bozyazı', 'Çamlıyayla', 'Erdemli',
                'Gülnar', 'Mezitli', 'Mut', 'Silifke', 'Tarsus', 'Toroslar', 'Yenişehir'
            ),
            'İstanbul' => array(
                'Adalar', 'Arnavutköy', 'Ataşehir', 'Avcılar', 'Bağcılar', 'Bahçelievler',
                'Bakırköy', 'Başakşehir', 'Bayrampaşa', 'Beşiktaş', 'Beykoz', 'Beylikdüzü',
                'Beyoğlu', 'Büyükçekmece', 'Çatalca', 'Çekmeköy', 'Esenler', 'Esenyurt',
                'Eyüpsultan', 'Fatih', 'Gaziosmanpaşa', 'Güngören', 'Kadıköy', 'Kağıthane',
                'Kartal', 'Küçükçekmece', 'Maltepe', 'Pendik', 'Sancaktepe', 'Sarıyer',
                'Silivri', 'Sultanbeyli', 'Sultangazi', 'Şile', 'Şişli', 'Tuzla',
                'Ümraniye', 'Üsküdar', 'Zeytinburnu'
            ),
            'İzmir' => array(
                'Aliağa', 'Balçova', 'Bayındır', 'Bayraklı', 'Bergama', 'Beydağ',
                'Bornova', 'Buca', 'Çeşme', 'Çiğli', 'Dikili', 'Foça',
                'Gaziemir', 'Güzelbahçe', 'Karabağlar', 'Karaburun', 'Karşıyaka', 'Kemalpaşa',
                'Kınık', 'Kiraz', 'Konak', 'Menderes', 'Menemen', 'Narlıdere',
                'Ödemiş', 'Seferihisar', 'Selçuk', 'Tire', 'Torbalı', 'Urla'
            ),
            'Kars' => array(
                'Akyaka', 'Arpaçay', 'Digor', 'Kağızman', 'Merkez', 'Sarıkamış',
                'Selim', 'Susuz'
            ),
            'Kastamonu' => array(
                'Abana', 'Ağlı', 'Araç', 'Azdavay', 'Bozkurt', 'Cide',
                'Çatalzeytin', 'Daday', 'Devrekani', 'Doğanyurt', 'Hanönü', 'İhsangazi',
                'İnebolu', 'Küre', 'Merkez', 'Pınarbaşı', 'Seydiler', 'Şenpazar',
                'Taşköprü', 'Tosya'
            ),
            'Kayseri' => array(
                'Akkışla', 'Bünyan', 'Develi', 'Felahiye', 'Hacılar', 'İncesu',
                'Kocasinan', 'Melikgazi', 'Özvatan', 'Pınarbaşı', 'Sarıoğlan', 'Sarız',
                'Talas', 'Tomarza', 'Yahyalı', 'Yeşilhisar'
            ),
            'Kırklareli' => array(
                'Babaeski', 'Demirköy', 'Kofçaz', 'Lüleburgaz', 'Merkez', 'Pehlivanköy',
                'Pınarhisar', 'Vize'
            ),
            'Kırşehir' => array(
                'Akçakent', 'Akpınar', 'Boztepe', 'Çiçekdağı', 'Kaman', 'Merkez',
                'Mucur'
            ),
            'Kocaeli' => array(
                'Başiskele', 'Çayırova', 'Darıca', 'Derince', 'Dilovası', 'Gebze',
                'Gölcük', 'İzmit', 'Kandıra', 'Karamürsel', 'Kartepe', 'Körfez'
            ),
            'Konya' => array(
                'Ahırlı', 'Akören', 'Akşehir', 'Altınekin', 'Beyşehir', 'Bozkır',
                'Cihanbeyli', 'Çeltik', 'Çumra', 'Derbent', 'Derebucak', 'Doğanhisar',
                'Emirgazi', 'Ereğli', 'Güneysınır', 'Hadim', 'Halkapınar', 'Hüyük',
                'Ilgın', 'Kadınhanı', 'Karapınar', 'Karatay', 'Kulu', 'Meram',
                'Sarayönü', 'Selçuklu', 'Seydişehir', 'Taşkent', 'Tuzlukçu', 'Yalıhüyük',
                'Yunak'
            ),
            'Kütahya' => array(
                'Altıntaş', 'Aslanapa', 'Çavdarhisar', 'Domaniç', 'Dumlupınar', 'Emet',
                'Gediz', 'Hisarcık', 'Merkez', 'Pazarlar', 'Simav', 'Şaphane',
                'Tavşanlı'
            ),
            'Malatya' => array(
                'Akçadağ', 'Arapgir', 'Arguvan', 'Battalgazi', 'Darende', 'Doğanşehir',
                'Doğanyol', 'Hekimhan', 'Kale', 'Kuluncak', 'Pütürge', 'Yazıhan',
                'Yeşilyurt'
            ),
            'Manisa' => array(
                'Ahmetli', 'Akhisar', 'Alaşehir', 'Demirci', 'Gölmarmara', 'Gördes',
                'Kırkağaç', 'Köprübaşı', 'Kula', 'Salihli', 'Sarıgöl', 'Saruhanlı',
                'Selendi', 'Soma', 'Şehzadeler', 'Turgutlu', 'Yunusemre'
            ),
            'Kahramanmaraş' => array(
                'Afşin', 'Andırın', 'Çağlayancerit', 'Dulkadiroğlu', 'Ekinözü', 'Elbistan',
                'Göksun', 'Nurhak', 'Onikişubat', 'Pazarcık', 'Türkoğlu'
            ),
            'Mardin' => array(
                'Artuklu', 'Dargeçit', 'Derik', 'Kızıltepe', 'Mazıdağı', 'Midyat',
                'Nusaybin', 'Ömerli', 'Savur', 'Yeşilli'
            ),
            'Muğla' => array(
                'Bodrum', 'Dalaman', 'Datça', 'Fethiye', 'Kavaklıdere', 'Köyceğiz',
                'Marmaris', 'Menteşe', 'Milas', 'Ortaca', 'Seydikemer', 'Ula',
                'Yatağan'
            ),
            'Muş' => array(
                'Bulanık', 'Hasköy', 'Korkut', 'Malazgirt', 'Merkez', 'Varto'
            ),
            'Nevşehir' => array(
                'Acıgöl', 'Avanos', 'Derinkuyu', 'Gülşehir', 'Hacıbektaş', 'Kozaklı',
                'Merkez', 'Ürgüp'
            ),
            'Niğde' => array(
                'Altunhisar', 'Bor', 'Çamardı', 'Çiftlik', 'Merkez', 'Ulukışla'
            ),
            'Ordu' => array(
                'Akkuş', 'Altınordu', 'Aybastı', 'Çamaş', 'Çatalpınar', 'Çaybaşı',
                'Fatsa', 'Gölköy', 'Gülyalı', 'Gürgentepe', 'İkizce', 'Kabadüz',
                'Kabataş', 'Korgan', 'Kumru', 'Mesudiye', 'Perşembe', 'Ulubey',
                'Ünye'
            ),
            'Rize' => array(
                'Ardeşen', 'Çamlıhemşin', 'Çayeli', 'Derepazarı', 'Fındıklı', 'Güneysu',
                'Hemşin', 'İkizdere', 'İyidere', 'Kalkandere', 'Merkez', 'Pazar'
            ),
            'Sakarya' => array(
                'Adapazarı', 'Akyazı', 'Arifiye', 'Erenler', 'Ferizli', 'Geyve',
                'Hendek', 'Karapürçek', 'Karasu', 'Kaynarca', 'Kocaali', 'Pamukova',
                'Sapanca', 'Serdivan', 'Söğütlü', 'Taraklı'
            ),
            'Samsun' => array(
                'Alaçam', 'Asarcık', 'Atakum', 'Ayvacık', 'Bafra', 'Canik',
                'Çarşamba', 'Havza', 'İlkadım', 'Kavak', 'Ladik', 'Ondokuz Mayıs',
                'Salıpazarı', 'Tekkeköy', 'Terme', 'Vezirköprü', 'Yakakent'
            ),
            'Siirt' => array(
                'Baykan', 'Eruh', 'Kurtalan', 'Merkez', 'Pervari', 'Şirvan',
                'Tillo'
            ),
            'Sinop' => array(
                'Ayancık', 'Boyabat', 'Dikmen', 'Durağan', 'Erfelek', 'Gerze',
                'Merkez', 'Saraydüzü', 'Türkeli'
            ),
            'Sivas' => array(
                'Akıncılar', 'Altınyayla', 'Divriği', 'Doğanşar', 'Gemerek', 'Gölova',
                'Gürün', 'Hafik', 'İmranlı', 'Kangal', 'Koyulhisar', 'Merkez',
                'Suşehri', 'Şarkışla', 'Ulaş', 'Yıldızeli', 'Zara'
            ),
            'Tekirdağ' => array(
                'Çerkezköy', 'Çorlu', 'Ergene', 'Hayrabolu', 'Kapaklı', 'Malkara',
                'Marmaraereğlisi', 'Muratlı', 'Saray', 'Süleymanpaşa', 'Şarköy'
            ),
            'Tokat' => array(
                'Almus', 'Artova', 'Başçiftlik', 'Erbaa', 'Merkez', 'Niksar',
                'Pazar', 'Reşadiye', 'Sulusaray', 'Turhal', 'Yeşilyurt', 'Zile'
            ),
            'Trabzon' => array(
                'Akçaabat', 'Araklı', 'Arsin', 'Beşikdüzü', 'Çaykara', 'Çarşıbaşı',
                'Dernekpazarı', 'Düzköy', 'Hayrat', 'Köprübaşı', 'Maçka', 'Of',
                'Ortahisar', 'Sürmene', 'Şalpazarı', 'Tonya', 'Vakfıkebir', 'Yomra'
            ),
            'Tunceli' => array(
                'Çemişgezek', 'Hozat', 'Mazgirt', 'Merkez', 'Nazımiye', 'Ovacık',
                'Pertek', 'Pülümür'
            ),
            'Şanlıurfa' => array(
                'Akçakale', 'Birecik', 'Bozova', 'Ceylanpınar', 'Eyyübiye', 'Halfeti',
                'Haliliye', 'Harran', 'Hilvan', 'Karaköprü', 'Siverek', 'Suruç',
                'Viranşehir'
            ),
            'Uşak' => array(
                'Banaz', 'Eşme', 'Karahallı', 'Merkez', 'Sivaslı', 'Ulubey'
            ),
            'Van' => array(
                'Bahçesaray', 'Başkale', 'Çaldıran', 'Çatak', 'Edremit', 'Erciş',
                'Gevaş', 'Gürpınar', 'İpekyolu', 'Muradiye', 'Özalp', 'Saray',
                'Tuşba'
            ),
            'Yozgat' => array(
                'Akdağmadeni', 'Aydıncık', 'Boğazlıyan', 'Çandır', 'Çayıralan', 'Çekerek',
                'Kadışehri', 'Merkez', 'Saraykent', 'Sarıkaya', 'Sorgun', 'Şefaatli',
                'Yenifakılı', 'Yerköy'
            ),
            'Zonguldak' => array(
                'Alaplı', 'Çaycuma', 'Devrek', 'Ereğli', 'Gökçebey', 'Kilimli',
                'Kozlu', 'Merkez'
            ),
            'Aksaray' => array(
                'Ağaçören', 'Eskil', 'Gülağaç', 'Güzelyurt', 'Merkez', 'Ortaköy',
                'Sarıyahşi'
            ),
            'Bayburt' => array(
                'Aydıntepe', 'Demirözü', 'Merkez'
            ),
            'Karaman' => array(
                'Ayrancı', 'Başyayla', 'Ermenek', 'Kazımkarabekir', 'Merkez', 'Sarıveliler'
            ),
            'Kırıkkale' => array(
                'Bahşılı', 'Balışeyh', 'Çelebi', 'Delice', 'Karakeçili', 'Keskin',
                'Merkez', 'Sulakyurt', 'Yahşihan'
            ),
            'Batman' => array(
                'Beşiri', 'Gercüş', 'Hasankeyf', 'Kozluk', 'Merkez', 'Sason'
            ),
            'Şırnak' => array(
                'Beytüşşebap', 'Cizre', 'Güçlükonak', 'İdil', 'Merkez', 'Silopi',
                'Uludere'
            ),
            'Bartın' => array(
                'Amasra', 'Kurucaşile', 'Merkez', 'Ulus'
            ),
            'Ardahan' => array(
                'Çıldır', 'Damal', 'Göle', 'Hanak', 'Merkez', 'Posof'
            ),
            'Iğdır' => array(
                'Aralık', 'Karakoyunlu', 'Merkez', 'Tuzluca'
            ),
            'Yalova' => array(
                'Altınova', 'Armutlu', 'Çınarcık', 'Çiftlikköy', 'Merkez', 'Termal'
            ),
            'Karabük' => array(
                'Eflani', 'Eskipazar', 'Merkez', 'Ovacık', 'Safranbolu', 'Yenice'
            ),
            'Kilis' => array(
                'Elbeyli', 'Merkez', 'Musabeyli', 'Polateli'
            ),
            'Osmaniye' => array(
                'Bahçe', 'Düziçi', 'Hasanbeyli', 'Kadirli', 'Merkez', 'Sumbas',
                'Toprakkale'
            ),
            'Düzce' => array(
                'Akçakoca', 'Cumayeri', 'Çilimli', 'Gölyaka', 'Gümüşova', 'Kaynaşlı',
                'Merkez', 'Yığılca'
            )
        );
    }
    
    /**
     * Belirli bir ile ait ilçeleri getir
     */
    public static function get_districts_by_province($province) {
        $districts = self::get_districts();
        
        // Eğer il kodu gönderildiyse, il adına çevir
        if (is_numeric($province) || (strlen($province) === 2 && ctype_digit($province))) {
            $provinces = self::get_provinces();
            $province = isset($provinces[$province]) ? $provinces[$province] : $province;
        }
        
        return isset($districts[$province]) ? $districts[$province] : array();
    }
    
    /**
     * JSON formatında il/ilçe verilerini getir (AJAX için)
     */
    public static function get_location_data_json() {
        return json_encode(array(
            'provinces' => self::get_provinces(),
            'districts' => self::get_districts()
        ));
    }
    
    /**
     * İl adından il kodunu getir
     */
    public static function get_province_code($province_name) {
        $provinces = self::get_provinces();
        return array_search($province_name, $provinces);
    }
    
    /**
     * İl kodundan il adını getir
     */
    public static function get_province_name($province_code) {
        $provinces = self::get_provinces();
        return isset($provinces[$province_code]) ? $provinces[$province_code] : '';
    }
    
    /**
     * İl validasyonu
     */
    public static function is_valid_province($province) {
        $provinces = self::get_provinces();
        return in_array($province, $provinces);
    }
    
    /**
     * İlçe validasyonu
     */
    public static function is_valid_district($province, $district) {
        $districts = self::get_districts_by_province($province);
        return in_array($district, $districts);
    }
}