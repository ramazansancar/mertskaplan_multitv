<?php
$footer = 'Kanallar kuruluş tarihine göre sıralanır. “Son yayın” ve “Son video” kayıtları gösterir. <a href="https://github.com/ramazansancar/mertskaplan_multitv/issues/new">Kanal önerin</a>';

// Sicil sırası ve kaynaklar için docs/Partiler.MD dosyasına bakın.
// Varsayılan sekme /streams. Güncel yayın arşivi olmayan kanallarda /videos kullanılır.
$channels = array(
    "Demokrat Parti (DP)" => ["channelId" => "UCu-bqQCx6GJry6glbuanLIA", "username" => "demokratparti7396", "tab" => "videos"],
    "Milliyetçi Hareket Partisi (MHP)" => ["channelId" => "UCoggvEhFysDZL6TI9GDmUBw", "username" => "milliyetcihareketpartisi", "tab" => "videos"],
    "Millet Partisi (MİLLET)" => ["channelId" => "UCqLvbGY25ysHw2NPvw87VRA", "username" => "milletpartisi", "tab" => "videos"],
    "Demokratik Sol Parti (DSP)" => ["channelId" => "UCnYvAMSLFtH8dshD9lHlWow", "username" => "demokratiksolparti2466"],
    // Önceki kullanıcı adı @vatanpartisi
    "Vatan Partisi" => ["channelId" => "UCE3W1rzzMDNikysE1ocwA2A", "username" => "VatanPartisi", "tab" => "videos"],
    "Cumhuriyet Halk Partisi (CHP)" => ["channelId" => "UC1CwT6tO2cvwkuviGSqDUog", "username" => "chpgenelmerkezi"],
    // Önceki kullanıcı adı @bbpgenelmerkezi
    "Büyük Birlik Partisi (BBP)" => ["channelId" => "UC8yJfQB9b5yylAFDY2QJfGA", "username" => "bbpgenelmerkez"],
    "Türkiye Komünist Partisi (TKP)" => ["channelId" => "UC376ZDYhRghmbXPQvqFnhNQ", "username" => "TurkiyeKomunistPartisi", "tab" => "videos"],
    "Sol Parti" => ["channelId" => "UCOrhAHBvzE07n9p7bENCzvg", "username" => "soltv3913", "tab" => "videos"],
    "Liberal Demokrat Parti (LDP)" => ["channelId" => "UC2_ct-6Mn77YlqqsYB4I4xg", "username" => "LiberalDemokratParti", "tab" => "videos"],
    "Emek Partisi (EMEP)" => ["channelId" => "UC4YBQxKkQ-gDXp-WTPqbYLA", "username" => "emekpartisi"],
    "Saadet Partisi (SAADET)" => ["channelId" => "UCTVlW56P24ITK0BwPKpeGow", "username" => "SaadetPartisiTV"],
    "Adalet ve Kalkınma Partisi (AK PARTİ)" => ["channelId" => "UCjoyxlyBIsI-99qbDGZs_0g", "username" => "akparti"],
    "Bağımsız Türkiye Partisi (BTP)" => ["channelId" => "UCRBaQUa3JsbuqHOW80MLfKg", "username" => "BagmszTurkiyePartisi"],
    // Önceki kullanıcı adı @EmekciHareketPartisiEHP
    "Emekçi Hareket Partisi (EHP)" => ["channelId" => "UCAf3OM3GwHZFwodDPjL6iCg", "username" => "EmekçiHareketPartisi-EHP", "tab" => "videos"],
    "Halkın Kurtuluş Partisi (HKP)" => ["channelId" => "UCEfCoZUPm032rQD49X_EcsQ", "username" => "TvKurtulus1", "tab" => "videos"],
    "Ezilenlerin Sosyalist Partisi (ESP)" => ["channelId" => "UCfLepSI4scStlqyVwdtvdDw", "username" => "ezilenlerinsosyalistpartisi", "tab" => "videos"],
    "Anavatan Partisi (ANAP)" => ["channelId" => "UCSGdzOr8-NLedcQR9VxbHbw", "username" => "AnavatanPartisi1983"],
    "Halkların Eşitlik ve Demokrasi Partisi (DEM PARTİ)" => ["channelId" => "UCcR5J5hmVJEgbEWxMcTep0w", "username" => "DEMGenelMerkezi"],
    "Hür Dava Partisi (HÜDA PAR)" => ["channelId" => "UCYgFZvC7kmiiGzhHKKdjCeA", "username" => "HÜDAPARİletişim"],
    "Sosyalist Yeniden Kuruluş Partisi (SYKP)" => ["channelId" => "UCWysMt4kOJ8HFV29MfnfuRQ", "username" => "SYKPGenelMerkez"],
    "İşçi Demokrasisi Partisi (İDP)" => ["channelId" => "UC0nsi_mdDjriGTc99gE485A", "username" => "iscidemokrasisipartisi", "tab" => "videos"],
    "İYİ Parti" => ["channelId" => "UCBY4GZ847-UqlJcSCxN7BtA", "username" => "iyiparti"],
    "Türkiye İşçi Partisi (TİP)" => ["channelId" => "UCdz16x_67E4vTvYcbl0qgww", "username" => "TIPGenelMerkez"],
    "Adalet Birlik Partisi (AB PARTİ)" => ["channelId" => "UCy15uTnVStBwa732bwCAItg", "username" => "AdaletBirlikPartisiABParti", "tab" => "videos"],
    "Yeniden Refah Partisi (YENİDEN REFAH)" => ["channelId" => "UCDtFg1pJL9wg-j1cTaE2VTw", "username" => "rprefahpartisi"],
    "Demokrasi ve Atılım Partisi (DEVA PARTİSİ)" => ["channelId" => "UCTsxsoRvvGwDVtMIj19jzyg", "username" => "devapartisi"],
    "Toplumsal Özgürlük Partisi (TÖP)" => ["channelId" => "UCt2qe8RWJulY_RneiiYcskg", "username" => "ToplumsalÖzgürlükPartisi", "tab" => "videos"],
    "Cumhuriyet ve İstiklal Partisi (CİP PARTİ)" => ["channelId" => "UCQndfpUv6FMx7bMz_LCtcVA", "username" => "CumhuriyetveİstiklalPartisi"],
    "Doğru Parti" => ["channelId" => "UCWllcQzZ_4eObfw8epP61dw", "username" => "DoğruParti", "tab" => "videos"],
    "Türkiye İttifakı Partisi (TÜRKİYE İTTİFAKI)" => ["channelId" => "UCzkJJPPiz6YS_0oi_NooAjw", "username" => "ittifakpartisi", "tab" => "videos"],
    "Yeniden Diriliş Partisi (YDP)" => ["channelId" => "UCUgxFxAa5Phtf105R9720JQ", "username" => "YDP-s3v", "tab" => "videos"],
    "Zafer Partisi" => ["channelId" => "UCyj_RIJNEka5Ff5QTK6qmFw", "username" => "zaferpartisi"],
    "Liberal Parti (LP)" => ["channelId" => "UCpuoncmaJxpPtOZaO2ZwnBA", "username" => "LiberalParti"],
    "Milli Yol Partisi (MİLLİ YOL)" => ["channelId" => "UCIjizfTIKM3cuwNQe19GDRQ", "username" => "MilliYolPartisi"],
    "Türkiye’nin Sesi Altınçağ Partisi (SES PARTİSİ)" => ["channelId" => "UCz_aac9xrQq-gzaYh6VW9FA", "username" => "TürkiyeninSesiAltınçağPartisi", "tab" => "videos"],
    "Adalet ve Hürriyet Partisi (AHP)" => ["channelId" => "UCMBEoVCLVA3EVH_nLFbWfAA", "username" => "AHP-TV-AdaletveHürriyetPartisi", "tab" => "videos"],
    "ATA Parti" => ["channelId" => "UC6vgCfLnPD2s5Ag3n8m_YhQ", "username" => "atapartimiz", "tab" => "videos"],
    "Sosyalist Cumhuriyet Partisi (SCP)" => ["channelId" => "UC-Z6qUee8XtGnV2xRO_FUgg", "username" => "scpteve", "tab" => "videos"],
    "Toplumcu Kurtuluş Partisi (1920 TKP)" => ["channelId" => "UC7lhOGdoYETS8dV29E8YfMA", "username" => "1920tkp", "tab" => "videos"],
    "Türkiye Sosyalist Partisi (TSP)" => ["channelId" => "UCD_aIClc8Y_bF-z14Qpu2aA", "username" => "tspmerkez", "tab" => "videos"],
    "Birleşik Komünist Parti (BKP)" => ["channelId" => "UCK74XOpEKAEB4bskxDBtCag", "username" => "BirleşikKomünistParti", "tab" => "videos"],
    "Anahtar Parti (A PARTİ)" => ["channelId" => "UCZDdMa-BSGZdRcFgjb80jgg", "username" => "anahtarpartiresmi"],
    "Hürriyet Partisi" => ["channelId" => "UCIasDazsUHsdHNr2R40Ls3w", "username" => "hurriyetpartisi", "tab" => "videos"],
    "Dost Parti" => ["channelId" => "UCVfIsIx0XujAJYQynJPNLOA", "username" => "DostParti"],
    "Anadolu Çınarları Partisi (AÇI PARTİSİ)" => ["channelId" => "UCVVLJISEvCbLe2NW7lDkBnA", "username" => "AnadoluçınarlarıPartisi-q6i", "tab" => "videos"],
    "Cumhuriyetçi Milletin Partisi (CMP)" => ["channelId" => "UCQHN3FHOn4WXWgcesjr0mfw", "username" => "CumhuriyetçiMilletinPartisi", "tab" => "videos"],
    "Cumhuriyet Emek Partisi (CEM PARTİ)" => ["channelId" => "UCxGnqvu3Qg3AEIcDUiiO_4g", "username" => "cumhuriyetemekpartisi", "tab" => "videos"],
    "Yeni Parti" => ["channelId" => "UCcDp51VjByPnaqGv3viaCDg", "username" => "yenipartiyiz"],

    // 16 Aralık 2026 kontrolünde güncel yayın veya video bulunamayan kanallar.
    // "Genç Parti (GENÇPARTİ)" => ["channelId" => "UC4JAiEopGNFGlNm1lXUbPlA", "username" => ""],
    // "Türkiye Sosyalist İşçi Partisi (TSİP)" => ["channelId" => "UCn1VSOAsNUsiHQGGvZCQAsw", "username" => ""],
    // "Teknoloji Kalkınma Partisi (TEK PARTİ)" => ["channelId" => "UCBIGJvIeYXKwhrRE49f_gmw", "username" => ""],
    // "Hak ve Özgürlükler Partisi (HAK-PAR)" => ["channelId" => "UCvPVWClAjEJ6WA2pz0f6HbA", "username" => ""],
    // "Yurt Partisi (YURT-P)" => ["channelId" => "UCFydYr01ATYWrpLvtH2-fRQ", "username" => ""],
    // "Yüce Diriliş Partisi (YÜCE DİRİ-P)" => ["channelId" => "UCz_NEUHfcxE1sAQceM_N9tw", "username" => ""],
    // "Demokratik Bölgeler Partisi (DBP)" => ["channelId" => "UCvmCHkrekohyRLDs0VQ6fiw", "username" => "DBPDemokratikBolgelerPartisi"],
    // "Hak ve Hakikat Partisi (HAK PARTİ)" => ["channelId" => "UCwwvIJjqWbzuXwmLm0lrpYw", "username" => ""],
    // "Özgürlük ve Sosyalizm Partisi (ÖSP)" => ["channelId" => "UCYFcPUhR1KU-oxo2K9KQ8Dg", "username" => ""],
    // "Yeni Türkiye Partisi (YTP)" => ["channelId" => "UC0QCCcLLdQEpH321ZU7uKTQ", "username" => "YTPYoutube"],
    // "Kadın Partisi (KP)" => ["channelId" => "UCMppSChyEdgrvohCeiAdO4g", "username" => "KadinPartisi"],
    // "Turan Hareketi Partisi (TURAN)" => ["channelId" => "UCr5PRP0gofOIY-QITCLQ-3A", "username" => "TuranHareketiPartisiOfficial"],
    // "Merkez Parti (MEP)" => ["channelId" => "UCpMog9DeHu1zBK73i9UrSjw", "username" => "MerkezPartiOfficial"],
    // "Türkiye Komünist Hareketi (TKH)" => ["channelId" => "UCjvTNWhCIWgRwYp80XjIp5w", "username" => "TürkiyeKomünistHareketi-TKH"],
    // "Adalet Partisi (AP)" => ["channelId" => "UC41CH6xI7uhrfXVxQP9Fb1w", "username" => "adaletpartisi9192"],
    // "Sosyalist Emekçiler Partisi (SEP)" => ["channelId" => "UCxjz2nWBHAQrekvCvYqrfbA", "username" => "SEPTV"],
    // "Yenilik Partisi (YP)" => ["channelId" => "UCjdHQNioS7dfF6CxkVQH-_g", "username" => "yenilikpartisi3630"],
    // "Ocak Partisi (OCAK)" => ["channelId" => "UCYln8oY-TFxhEZUSSPAqFAQ", "username" => "ocakpartisi"],
    // "Devrim Partisi (DEVRİM)" => ["channelId" => "UC5MZ0D4ARC_angDel_pUP2g", "username" => "Devrim_Partisi"],
    // "Anadolu Cumhuriyet Partisi (ACP)" => ["channelId" => "UCBQkia31e6TrgxfiY1Jn6Lg", "username" => "acporgtr"],
    // "Kutlu Parti" => ["channelId" => "UCWQb5aavQKwwBq5QtSNidjg", "username" => "kutlupartiresmi"],
    // "Yeni Yol" => ["channelId" => "UCNwEPEMO4xLA7McQA2QpayA", "username" => "YeniYolTBMM"],

    // Partiyle bağlantısı ayrıca doğrulanacak adaylar.
    // "Müdafaa-i Hukuk Hareketi Partisi (MHHP)" => ["channelId" => "UCZ93tRqFqciui_oftAMDfdA", "username" => "mudafaa-ihukukhareketipart6152", "tab" => "videos"],
    // MHHP için önceki aday UCCqmf4a1UFATcerzwk9EWRg
    // "İnsan ve Özgürlük Partisi" => ["channelId" => "UCmI94tRSier0d8kBhRULpTQ", "username" => "insanveözgürlükpartisi", "tab" => "videos"],
    // "Yeşil Sol Parti (YSP)" => ["channelId" => "UCI0ksV-CYgP2BCl2dObGYVg", "username" => "YesilSolParti", "tab" => "videos"],
    // "Küresel Adalet ve Liyakat Partisi (KALP)" => ["channelId" => "UCG5TjvCgxYGvHF-Ez6Nracw", "username" => "kalp__turkiye", "tab" => "videos"],
    // "Yeni Yüzyıl Partisi (YENİ YÜZYIL)" => ["channelId" => "UCnMCH8kJ8ggMoXD3cJLoyQw", "username" => "YeniyüzyılPartisi-t4d", "tab" => "videos"],
    // "Yükselen Türkiye Partisi (YT-PARTİ)" => ["channelId" => "UC5GJuOVUzSYgyvaL45CKCVA", "username" => "yükselentürkiye", "tab" => "videos"],
    // "Bizim Parti" => ["channelId" => "UC4VwlMEDqSJUOuHvv_pFW_w", "username" => "BizimParti", "tab" => "videos"],
    // "Çağdaş Yeni Nesil Partisi (Ç.Y.N.P)" => ["channelId" => "UCGI6JYT379okw5gkHX4uFlA", "username" => "ÇağdaşYeninesilPartisi", "tab" => "videos"],
    // "Huzur ve Güven Partisi (HUZUR VE GÜVEN)" => ["channelId" => "UCF8jMbfcMASFYxPyjrnxAMA", "username" => "hphuzur", "tab" => "videos"],

    // Önceki eşleştirmeler. Bu kimlikleri yeniden etkinleştirmeden önce kontrol edin.
    // "Adalet ve Kalkınma Partisi (AK PARTİ)" => ["channelId" => "UCiHR69jCQX8uoH-B1tX6lzg", "username" => "akparti"], // Bu kimlik Recep Tayyip Erdoğan’ın kişisel kanalıdır.
    // "Halkların Demokratik Partisi (HDP)" => ["channelId" => "UCcR5J5hmVJEgbEWxMcTep0w", "username" => "DEMGenelMerkezi"], // Bu kimlik artık DEM Parti satırında kullanılıyor.
    // "Hür Dava Partisi (HÜDA PAR)" => ["channelId" => "UC40AyQESu_fuAmVwxxp5S0g", "username" => "HUDAPARHurDavaPartisi"], // YouTube bu hesabı kaldırmış.

    // docs/Partiler.MD içindeki güncel sicil listesinde bulunmayan eski kayıtlar.
    // "Bağımsız Cumhuriyet Partisi (BCP)" => ["channelId" => "UCQt6BXKZF6tR1HSqOOv8V2g", "username" => "bagimsizcumhuriyetpartisi"],
    // "İşçinin Kendi Partisi (İKEP)" => ["channelId" => "UCAcPFjLA1BPU6EZ5DoivVBA", "username" => ""],
    // "Gelecek Partisi (GELECEK PARTİSİ)" => ["channelId" => "UCiiB5B9F9vmvyX8iKaFV5TA", "username" => "GelecekPartisiTR"],
    // "Memleket Partisi (MEMLEKET)" => ["channelId" => "UCyxWsC79bExABfH4HYq74SA", "username" => "MemleketPartisi"],
);
