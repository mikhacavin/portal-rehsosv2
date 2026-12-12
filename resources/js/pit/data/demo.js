import { date, pitClock } from '../core.js';

// Dummy data only — replace with Controller/Eloquent data in Laravel.
const DATA={...pitClock(),accounts:[{id:'sh',name:'Sentra Handayani',short:'SH',role:'Satker',target:1200,pm:1092,pagu:48000000000,realisasi:42720000000},{id:'pusat',name:'Ditjen Rehabilitasi Sosial',short:'DR',role:'Pusat',target:123601,pm:112180,pagu:1200000000000,realisasi:1080000000000},{id:'pp',name:'Pengelola PIT',short:'PP',role:'Admin/PP',target:123601,pm:112180,pagu:1200000000000,realisasi:1080000000000}],period:'2026-11-30',agendas:[{id:'a1',date:'2026-12-07',title:'Rakor Persiapan Laporan Capaian Bulanan',category:'Rapat koordinasi',where:'Daring',time:'09.00 WIB',desc:'Koordinasi persiapan konsolidasi laporan capaian bulanan dan penyandingan data sumber.',deadline:false},{id:'a2',date:'2026-12-10',title:'Finalisasi Data Capaian November',category:'Pelaporan',where:'Seluruh satker',time:'16.00 WIB',desc:'Pemeriksaan dan finalisasi data capaian penerima manfaat serta realisasi anggaran periode November 2026.',deadline:true},{id:'a3',date:'2026-12-28',title:'Evaluasi Pelaksanaan Program Triwulan IV',category:'Evaluasi',where:'Daring',time:'09.00 WIB',desc:'Evaluasi pelaksanaan program dan pembahasan tindak lanjut akhir tahun.',deadline:false}],links:[{id:'l1',title:'SIKS-CC',icon:'grid',category:'Layanan',desc:'Sistem Informasi Kesejahteraan Sosial – Case Conference.'},{id:'l2',title:'MyIntress',icon:'chart',category:'Pelaporan',desc:'Monitoring capaian program dan realisasi anggaran.'},{id:'l3',title:'SAKTI',icon:'folder',category:'Penganggaran',desc:'Sistem Aplikasi Keuangan Tingkat Instansi.'},{id:'l4',title:'OM-SPAN',icon:'chart',category:'Penganggaran',desc:'Monitoring pelaksanaan anggaran.'},{id:'l5',title:'KRISNA',icon:'grid',category:'Perencanaan',desc:'Kolaborasi perencanaan dan penganggaran.'},{id:'l6',title:'Google Drive Bersama',icon:'folder',category:'Dokumen',desc:'Akses dokumen bersama internal.'}],docs:[{id:'d1',title:'Pedoman Pelaporan Capaian Program TA 2026',date:'2026-12-02',category:'Pedoman',type:'PDF',desc:'Contoh metadata pedoman penyusunan laporan capaian program.'},{id:'d2',title:'Format Rekapitulasi Capaian Bulanan',date:'2026-12-01',category:'Format Pelaporan',type:'XLSX',desc:'Contoh metadata format rekapitulasi capaian bulanan.'},{id:'d3',title:'Panduan Pengisian SIKS-CC',date:'2026-11-28',category:'Panduan Teknis',type:'PDF',desc:'Contoh metadata panduan pengisian data capaian.'}],news:[{id:'n1',title:'Pembaruan Fitur Pusat Dokumen',date:'2026-12-02',category:'Pembaruan',desc:'Simulasi informasi: fitur Pusat Dokumen memudahkan pengguna menemukan pedoman, regulasi, dan format pelaporan.'},{id:'n2',title:'Penyesuaian Alur Unggah Dokumen Pelaporan',date:'2026-11-30',category:'Informasi',desc:'Simulasi informasi: dokumen dikelola oleh PP melalui validasi metadata sebelum dipublikasikan.'}]};
// Shared agenda fixtures; augment existing dashboard data with PDF reference dates.
DATA.agendas.push(
 {id:'a4',date:'2026-12-15',title:'Reviu Anggaran TA 2027',short:'Reviu Anggaran',category:'Anggaran',where:'Seluruh satker',time:'09.00 WIB',desc:'Reviu usulan anggaran dan penyesuaian rencana kerja tahun anggaran 2027.',deadline:false},
 {id:'a5',date:'2026-12-21',title:'Rapat Evaluasi Program',short:'Rapat Program',category:'Agenda',where:'Daring',time:'09.00 WIB',desc:'Evaluasi capaian program dan tindak lanjut pelaksanaan rehabilitasi sosial.',deadline:false},
 {id:'a6',date:'2026-12-28',title:'Batas Pelaporan Akhir Tahun',short:'Batas Pelaporan',category:'Deadline',where:'Seluruh satker',time:'16.00 WIB',desc:'Batas finalisasi laporan akhir tahun anggaran 2026.',deadline:true}
);
DATA.agendas[0].short='Rakor Laporan';DATA.agendas[1].short='Finalisasi Capaian';DATA.agendas[2].short='Evaluasi Triwulan IV';
const lkMeta={
 l1:{icon:'users',pinned:true,blue:true,quick:'Manajemen kasus',desc:'Sistem Informasi Kesejahteraan Sosial – Case Conference.'},
 l2:{icon:'layout',pinned:true,blue:false,quick:'Monitoring program',desc:'Aplikasi manajemen program dan layanan Rehabilitasi Sosial.'},
 l3:{icon:'table',pinned:false,blue:false,desc:'Sistem Aplikasi Keuangan Tingkat Instansi.'},
 l4:{icon:'chart',pinned:false,blue:true,desc:'Online Monitoring SPAN untuk pemantauan anggaran.'},
 l5:{icon:'grid',pinned:false,blue:false,desc:'Kolaborasi Perencanaan dan Informasi Kinerja Anggaran.'},
 l6:{icon:'folder',pinned:false,blue:true,desc:'Penyimpanan dan berbagi dokumen kerja bersama.'}
};
DATA.links.forEach(l=>Object.assign(l,{url:''},lkMeta[l.id]||{}));

DATA.docs = [
  {
    "id": "d1",
    "title": "Pedoman Pelaporan Capaian Program TA 2026",
    "date": "2026-12-02",
    "category": "Pedoman",
    "type": "PDF",
    "scope": "umum",
    "version": 2,
    "desc": "Contoh acuan pengelompokan dan rekapitulasi capaian program.",
    "status": "published",
    "filename": "Pedoman_Pelaporan_Capaian_Program_TA_2026.pdf",
    "size": 2133,
    "preview": null,
    "sample": true,
    "asset": "assets/documents/d1.pdf"
  },
  {
    "id": "d2",
    "title": "Format Rekapitulasi Capaian Bulanan",
    "date": "2026-12-01",
    "category": "Format Pelaporan",
    "type": "XLSX",
    "scope": "umum",
    "version": 1,
    "desc": "Contoh format rekap target dan realisasi penerima manfaat.",
    "status": "published",
    "filename": "Format_Rekapitulasi_Capaian_Bulanan.xlsx",
    "size": 5205,
    "preview": [
      [
        "Kelompok Sasaran",
        "Target",
        "Realisasi"
      ],
      [
        "Anak",
        100,
        90
      ],
      [
        "Disabilitas",
        120,
        108
      ],
      [
        "Lansia",
        80,
        72
      ]
    ],
    "sample": true,
    "asset": "assets/documents/d2.xlsx"
  },
  {
    "id": "d3",
    "title": "Panduan Pengisian SIKS-CC",
    "date": "2026-11-28",
    "category": "Panduan Teknis",
    "type": "PDF",
    "scope": "umum",
    "version": 1,
    "desc": "Contoh panduan alur pengisian data penerima manfaat.",
    "status": "published",
    "filename": "Panduan_Pengisian_SIKS-CC.pdf",
    "size": 2123,
    "preview": null,
    "sample": true,
    "asset": "assets/documents/d3.pdf"
  },
  {
    "id": "d4",
    "title": "Pedoman Pelaksanaan ATENSI",
    "date": "2026-11-27",
    "category": "Pedoman",
    "type": "PDF",
    "scope": "umum",
    "version": 2,
    "desc": "Dokumen simulasi untuk pengujian direktori pedoman.",
    "status": "published",
    "filename": "Pedoman_Pelaksanaan_ATENSI.pdf",
    "size": 2114,
    "preview": null,
    "sample": true,
    "asset": "assets/documents/d4.pdf"
  },
  {
    "id": "d5",
    "title": "Indeks Referensi Regulasi Rehabilitasi Sosial",
    "date": "2026-11-25",
    "category": "Regulasi",
    "type": "PDF",
    "scope": "umum",
    "version": 1,
    "desc": "Contoh daftar referensi regulasi; bukan naskah regulasi resmi.",
    "status": "published",
    "filename": "Indeks_Referensi_Regulasi_Rehabilitasi_Sosial.pdf",
    "size": 2115,
    "preview": null,
    "sample": true,
    "asset": "assets/documents/d5.pdf"
  },
  {
    "id": "d6",
    "title": "Panduan Penggunaan MyIntress",
    "date": "2026-11-22",
    "category": "Panduan Teknis",
    "type": "PDF",
    "scope": "umum",
    "version": 1,
    "desc": "Contoh daftar tahapan monitoring dan konsolidasi laporan.",
    "status": "published",
    "filename": "Panduan_Penggunaan_MyIntress.pdf",
    "size": 2133,
    "preview": null,
    "sample": true,
    "asset": "assets/documents/d6.pdf"
  },
  {
    "id": "d7",
    "title": "Rekapitulasi Anggaran November 2026",
    "date": "2026-11-30",
    "category": "Anggaran",
    "type": "XLSX",
    "scope": "sh",
    "version": 2,
    "desc": "Contoh rekapitulasi pagu dan realisasi anggaran Sentra Handayani.",
    "status": "published",
    "filename": "Rekapitulasi_Anggaran_November_2026.xlsx",
    "size": 5203,
    "preview": [
      [
        "Jenis Belanja",
        "Pagu (Rp)",
        "Realisasi (Rp)"
      ],
      [
        "Pegawai",
        10000000,
        8000000
      ],
      [
        "Barang",
        20000000,
        16000000
      ],
      [
        "Modal",
        30000000,
        25000000
      ]
    ],
    "sample": true,
    "asset": "assets/documents/d7.xlsx"
  },
  {
    "id": "d8",
    "title": "Laporan Capaian Program November 2026",
    "date": "2026-11-30",
    "category": "Laporan",
    "type": "PDF",
    "scope": "sh",
    "version": 1,
    "desc": "Contoh dokumen laporan bulanan Sentra Handayani.",
    "status": "published",
    "filename": "Laporan_Capaian_Program_November_2026.pdf",
    "size": 2103,
    "preview": null,
    "sample": true,
    "asset": "assets/documents/d8.pdf"
  },
  {
    "id": "d9",
    "title": "Format Monitoring Tindak Lanjut",
    "date": "2026-11-26",
    "category": "Format Pelaporan",
    "type": "XLSX",
    "scope": "stis",
    "version": 1,
    "desc": "Contoh format monitoring tindak lanjut kegiatan STIS.",
    "status": "published",
    "filename": "Format_Monitoring_Tindak_Lanjut.xlsx",
    "size": 5202,
    "preview": [
      [
        "Kelompok Sasaran",
        "Target",
        "Realisasi"
      ],
      [
        "Anak",
        100,
        90
      ],
      [
        "Disabilitas",
        120,
        108
      ],
      [
        "Lansia",
        80,
        72
      ]
    ],
    "sample": true,
    "asset": "assets/documents/d9.xlsx"
  },
  {
    "id": "d10",
    "title": "Laporan Capaian Program November 2026",
    "date": "2026-11-29",
    "category": "Laporan",
    "type": "PDF",
    "scope": "stis",
    "version": 1,
    "desc": "Contoh dokumen laporan bulanan Sentra Terpadu Inten Soeweno.",
    "status": "published",
    "filename": "Laporan_Capaian_Program_November_2026.pdf",
    "size": 2112,
    "preview": null,
    "sample": true,
    "asset": "assets/documents/d10.pdf"
  },
  {
    "id": "d11",
    "title": "Rekapitulasi Konsolidasi Ditjen Rehsos",
    "date": "2026-11-30",
    "category": "Anggaran",
    "type": "XLSX",
    "scope": "pusat",
    "version": 2,
    "desc": "Contoh struktur data konsolidasi satuan kerja.",
    "status": "published",
    "filename": "Rekapitulasi_Konsolidasi_Ditjen_Rehsos.xlsx",
    "size": 5204,
    "preview": [
      [
        "Jenis Belanja",
        "Pagu (Rp)",
        "Realisasi (Rp)"
      ],
      [
        "Pegawai",
        10000000,
        8000000
      ],
      [
        "Barang",
        20000000,
        16000000
      ],
      [
        "Modal",
        30000000,
        25000000
      ]
    ],
    "sample": true,
    "asset": "assets/documents/d11.xlsx"
  },
  {
    "id": "d12",
    "title": "Catatan Evaluasi Triwulan IV",
    "date": "2026-12-03",
    "category": "Laporan",
    "type": "PDF",
    "scope": "pusat",
    "version": 1,
    "desc": "Dokumen draf untuk menguji alur pengelolaan.",
    "status": "draft",
    "filename": "Catatan_Evaluasi_Triwulan_IV.pdf",
    "size": 2108,
    "preview": null,
    "sample": true,
    "asset": "assets/documents/d12.pdf"
  }
];

DATA.people = [
  {
    "id": "p1",
    "group": "pusat",
    "name": "Nama Pejabat 01",
    "role": "Direktur Jenderal Rehabilitasi Sosial",
    "shortRole": "Direktur Jenderal",
    "unit": "Ditjen Rehabilitasi Sosial",
    "location": "",
    "region": "",
    "type": "",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": null,
    "placement": "below",
    "sort_order": 0,
    "photo_url": "assets/media/pejabat/p1.jpg"
  },
  {
    "id": "p2",
    "group": "pusat",
    "name": "Nama Pejabat 02",
    "role": "Sekretaris Direktorat Jenderal Rehabilitasi Sosial",
    "shortRole": "Sekretaris Ditjen",
    "unit": "Sekretariat Ditjen Rehsos",
    "location": "",
    "region": "",
    "type": "",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": "p1",
    "placement": "side-right",
    "sort_order": 1,
    "photo_url": "assets/media/pejabat/p2.jpg"
  },
  {
    "id": "p3",
    "group": "pusat",
    "name": "Nama Pejabat 03",
    "role": "Direktur Rehabilitasi Sosial Anak",
    "shortRole": "Direktur Rehabilitasi Sosial Anak",
    "unit": "Direktorat Rehabilitasi Sosial Anak",
    "location": "",
    "region": "",
    "type": "",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": "p1",
    "placement": "below",
    "sort_order": 2,
    "photo_url": "assets/media/pejabat/p3.jpg"
  },
  {
    "id": "p4",
    "group": "pusat",
    "name": "Nama Pejabat 04",
    "role": "Direktur Rehabilitasi Sosial Penyandang Disabilitas",
    "shortRole": "Direktur Rehabilitasi Sosial Penyandang Disabilitas",
    "unit": "Direktorat Rehabilitasi Sosial Penyandang Disabilitas",
    "location": "",
    "region": "",
    "type": "",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": "p1",
    "placement": "below",
    "sort_order": 3,
    "photo_url": "assets/media/pejabat/p4.jpg"
  },
  {
    "id": "p5",
    "group": "pusat",
    "name": "Nama Pejabat 05",
    "role": "Direktur Rehabilitasi Sosial Lanjut Usia",
    "shortRole": "Direktur Rehabilitasi Sosial Lanjut Usia",
    "unit": "Direktorat Rehabilitasi Sosial Lanjut Usia",
    "location": "",
    "region": "",
    "type": "",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": "p1",
    "placement": "below",
    "sort_order": 4,
    "photo_url": "assets/media/pejabat/p5.jpg"
  },
  {
    "id": "p6",
    "group": "pusat",
    "name": "Nama Pejabat 06",
    "role": "Direktur Rehabilitasi Sosial Korban Penyalahgunaan NAPZA dan ODHIV",
    "shortRole": "Direktur Rehabilitasi Sosial Korban Penyalahgunaan NAPZA dan ODHIV",
    "unit": "Direktorat Rehabilitasi Sosial Korban Penyalahgunaan NAPZA dan ODHIV",
    "location": "",
    "region": "",
    "type": "",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": "p1",
    "placement": "below",
    "sort_order": 5,
    "photo_url": "assets/media/pejabat/p6.jpg"
  },
  {
    "id": "p7",
    "group": "pusat",
    "name": "Nama Pejabat 07",
    "role": "Direktur Rehabilitasi Sosial Tuna Sosial dan Korban Perdagangan Orang",
    "shortRole": "Direktur Rehabilitasi Sosial Tuna Sosial dan Korban Perdagangan Orang",
    "unit": "Direktorat Rehabilitasi Sosial Tuna Sosial dan Korban Perdagangan Orang",
    "location": "",
    "region": "",
    "type": "",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": "p1",
    "placement": "below",
    "sort_order": 6,
    "photo_url": "assets/media/pejabat/p7.jpg"
  },
  {
    "id": "p8",
    "group": "sentra",
    "name": "Nama Pejabat 08",
    "role": "Kepala Sentra Terpadu Inten Soeweno",
    "shortRole": "Kepala Sentra Terpadu Inten Soeweno",
    "unit": "Sentra Terpadu Inten Soeweno",
    "location": "Bogor, Jawa Barat",
    "region": "Jawa Barat",
    "type": "Sentra Terpadu",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": null,
    "placement": "below",
    "sort_order": 7,
    "photo_url": "assets/media/pejabat/p8.jpg"
  },
  {
    "id": "p9",
    "group": "sentra",
    "name": "Nama Pejabat 09",
    "role": "Kepala Sentra Handayani",
    "shortRole": "Kepala Sentra Handayani",
    "unit": "Sentra Handayani",
    "location": "Jakarta Timur, DKI Jakarta",
    "region": "DKI Jakarta",
    "type": "Sentra",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": null,
    "placement": "below",
    "sort_order": 8,
    "photo_url": "assets/media/pejabat/p9.jpg"
  },
  {
    "id": "p10",
    "group": "sentra",
    "name": "Nama Pejabat 10",
    "role": "Kepala Sentra Galih Pakuan",
    "shortRole": "Kepala Sentra Galih Pakuan",
    "unit": "Sentra Galih Pakuan",
    "location": "Sukabumi, Jawa Barat",
    "region": "Jawa Barat",
    "type": "Sentra",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": null,
    "placement": "below",
    "sort_order": 9,
    "photo_url": "assets/media/pejabat/p10.jpg"
  },
  {
    "id": "p11",
    "group": "sentra",
    "name": "Nama Pejabat 11",
    "role": "Kepala Sentra Terpadu Pangudi Luhur",
    "shortRole": "Kepala Sentra Terpadu Pangudi Luhur",
    "unit": "Sentra Terpadu Pangudi Luhur",
    "location": "Bekasi, Jawa Barat",
    "region": "Jawa Barat",
    "type": "Sentra Terpadu",
    "sample": true,
    "start": "",
    "updated": "2026-12-07",
    "parent_id": null,
    "placement": "below",
    "sort_order": 10,
    "photo_url": "assets/media/pejabat/p11.jpg"
  }
];

DATA.banners = [
  {
    "id": "b1",
    "title": "Finalisasi Pelaporan Akhir Tahun",
    "desc": "Pastikan pembaruan capaian kinerja sesuai jadwal pelaporan.",
    "image": "assets/media/banner/b1.svg"
  },
  {
    "id": "b2",
    "title": "Pusat Dokumen Terpadu",
    "desc": "Temukan pedoman, regulasi, dan format pelaporan dalam satu tempat.",
    "image": "assets/media/banner/b2.svg"
  },
  {
    "id": "b3",
    "title": "Satu Portal, Informasi Terpadu",
    "desc": "Akses target, anggaran, agenda, dan tautan aplikasi kerja.",
    "image": "assets/media/banner/b3.svg"
  }
];


export { DATA };
