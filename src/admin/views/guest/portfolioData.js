export const PORTFOLIO_CONTENT = {
    vi: {
        nav: {
            chapters: [
                { id: 'hero', index: '01', label: 'Tổng quan' },
                { id: 'about', index: '02', label: 'Hành trình Senior' },
                { id: 'skills', index: '03', label: 'Năng lực lõi' },
                { id: 'cases', index: '04', label: 'Dự án Rynan' },
                { id: 'earlier', index: '05', label: 'Dự án khác & Học vấn' },
                { id: 'contact', index: '06', label: 'Liên hệ' },
            ],
            adminLogin: 'Cổng quản trị',
            scrollHint: 'Cuộn hoặc dùng phím ↑ ↓ để chuyển chương',
        },
        hero: {
            eyebrow: 'RYNAN TECHNOLOGIES VIETNAM • 2025 – NAY',
            name: 'Lâm Huệ Trung',
            role: 'Senior Software Engineer',
            subtitle: 'Fullstack • GIS & Spatial Systems • Mobile Architecture',
            summary:
                'Kiến trúc sư và kỹ sư phát triển hệ thống nông nghiệp số, bản đồ GIS cấp tỉnh/thành phố và ứng dụng di động hiệu năng cao. Tập trung vào tính ổn định chuẩn doanh nghiệp, tối ưu dữ liệu lớn và trải nghiệm người dùng sắc nét.',
            ctaPrimary: 'Khám phá 5 Case Studies',
            ctaSecondary: 'Kết nối hợp tác',
            metrics: [
                { value: '05+', label: 'Hệ thống cấp Tỉnh / TP', sub: 'VDAPES, TP.HCM, Đắk Lắk, Đồng Tháp, Vĩnh Long' },
                { value: '82 Xã', label: 'Phạm vi quản trị Nông thôn mới', sub: 'Biểu đồ tiêu chí & tự đánh giá đa cấp' },
                { value: '~24 MB', label: 'Tối ưu dung lượng Mobile App', sub: 'Cải thiện tốc độ tải bản đồ lần đầu' },
                { value: 'End-to-End', label: 'Kiến trúc & Bàn giao chuẩn', sub: 'Web, Mobile iOS/Android, GIS & Tài liệu DB' },
            ],
        },
        about: {
            eyebrow: '02 / HÀNH TRÌNH & TƯ DUY KIẾN TRÚC',
            title: 'Từ lập trình tính năng đến làm chủ hệ thống thực chiến',
            lead: 'Trong suốt quá trình làm việc tại Rynan Technologies, tôi đã trực tiếp dẫn dắt và tối ưu nhiều phân hệ phức tạp trải dài từ Web Dashboard, Bản đồ GIS đa lớp, GenAI dự báo đến Mobile App iOS/Android.',
            pillars: [
                {
                    code: 'ARCH',
                    title: 'Tư duy hệ thống & Chuẩn hóa',
                    desc: 'Chuẩn hóa xử lý lỗi toàn hệ thống (SQL, validation, session), thiết kế cấu trúc phân quyền động theo cấp hành chính (tỉnh, chi cục, xã) và lập tài liệu kiến trúc DB/Source bàn giao.',
                },
                {
                    code: 'PERF',
                    title: 'Tối ưu hiệu năng & Trải nghiệm',
                    desc: 'Giảm dung lượng Mobile App xuống ~24 MB, tối ưu tốc độ tải bản đồ GIS lần đầu, cải thiện cache API thống kê và đồng bộ UI/UX mượt mà giữa Desktop, Tablet và Mobile.',
                },
                {
                    code: 'SEC',
                    title: 'Bảo mật & Độ tin cậy vận hành',
                    desc: 'Tăng cường Security Headers, kiểm soát ẩn thông tin nhạy cảm (Mã số vùng trồng, Mã nội địa) cho khách chưa đăng nhập, kiểm tra định dạng template trước khi Import.',
                },
            ],
            timeline: [
                {
                    period: '2025 – Nay',
                    role: 'Senior Software Engineer — Rynan Technologies',
                    detail: 'Phát triển & tối ưu hệ sinh thái VDAPES, Thủy lợi TP.HCM, Bản đồ số Đắk Lắk, TXNG Nông sản Đồng Tháp và Bản đồ GenAI.',
                },
                {
                    period: '2021 – 2025',
                    role: 'Kỹ sư Công nghệ Thông tin — Đại học Trà Vinh (TVU)',
                    detail: 'Xây dựng nền tảng vững chắc về Web Fullstack, cơ sở dữ liệu, kiến trúc phần mềm và các sản phẩm thực tế.',
                },
            ],
        },
        skills: {
            eyebrow: '03 / NĂNG LỰC KỸ THUẬT LÕI',
            title: '4 Trụ cột công nghệ triển khai thực tế',
            subtitle: 'Không liệt kê phần trăm cảm tính — mỗi công nghệ dưới đây đều đã được kiểm chứng qua các hệ thống vận hành thực tế.',
            groups: [
                {
                    index: '01',
                    title: 'Backend & System Architecture',
                    desc: 'Thiết kế API chịu tải, phân quyền đa cấp hành chính, xử lý Import/Export Excel quy mô lớn và chuẩn hóa error handling.',
                    tags: ['Laravel / PHP', 'Node.js', 'RESTful API', 'PostgreSQL / PostGIS', 'MySQL', 'MongoDB', 'Redis Cache', 'RBAC & Security Headers'],
                },
                {
                    index: '02',
                    title: 'Frontend & Data Visualization',
                    desc: 'Xây dựng giao diện quản trị phức tạp, biểu đồ phân tích tương quan côn trùng, tiến độ nông thôn mới và trải nghiệm song ngữ.',
                    tags: ['Vue 2 / Vue 3', 'Vuetify', 'ReactJS', 'Tailwind CSS', 'ECharts', 'GSAP & Lenis', 'Responsive Desktop/Tablet', 'i18n VI/EN'],
                },
                {
                    index: '03',
                    title: 'GIS, Spatial & GenAI Maps',
                    desc: 'Bản đồ số đa lớp (sông kênh, rừng quy hoạch, nông sản, di trú côn trùng), bản đồ nhiệt độ & xâm nhập mặn tích hợp GenAI.',
                    tags: ['OpenLayers', 'GeoJSON / Vector Layers', 'Tile Cache', 'Auto-Focus Ranh giới', 'Bản đồ Xâm nhập mặn', 'Bản đồ Nhiệt độ GenAI', 'Timeline Playback'],
                },
                {
                    index: '04',
                    title: 'Mobile & Delivery Engineering',
                    desc: 'Phát triển & tối ưu ứng dụng di động đa nền tảng, build iOS/Android, tối ưu dung lượng ~24MB và đóng gói bàn giao chuẩn.',
                    tags: ['Mobile Web / Hybrid App', 'iOS & Android Build', 'App Size Optimization (~24MB)', 'SMS OTP Flow', 'System & DB Documentation', 'Git & CI/CD'],
                },
            ],
        },
        cases: {
            eyebrow: '04 / FEATURED CASE STUDIES — RYNAN TECHNOLOGIES (2025–2026)',
            title: 'Sản phẩm thực chiến cấp Tỉnh & Thành phố',
            viewDetail: 'Xem chi tiết kiến trúc',
            closeDetail: 'Đóng',
            problemLabel: 'Bối cảnh & Thách thức',
            solutionLabel: 'Giải pháp Kỹ thuật',
            impactLabel: 'Kết quả & Quy mô',
            items: [
                {
                    id: 'vdapes',
                    tag: 'AgriTech • Data Viz • GIS',
                    year: '2026',
                    title: 'Hệ sinh thái VDAPES & Nông thôn mới',
                    shortDesc: 'Nền tảng chuyển đổi số nông nghiệp đa phân hệ (Trồng trọt & BVTV, Kiểm lâm, Thủy sản, Thủy lợi, PTNT) và thống kê côn trùng thông minh.',
                    image: '/images/portfolio/rynan/vdapes-analytics.png',
                    secondaryImage: '/images/portfolio/rynan/vdapes-forest-gis.png',
                    metrics: ['82 Xã NTM', '5 Phân hệ Chi cục', 'ECharts & Excel Export'],
                    problem:
                        'Dữ liệu nông nghiệp phân tán qua nhiều chi cục (Vĩnh Long, Đồng Tháp...) với đơn vị hành chính thay đổi theo mô hình chính quyền 2 cấp; cần thống kê tương quan côn trùng (Gây hại / Thiên địch / Vô hại) và theo dõi tiêu chí Nông thôn mới theo thời gian thực.',
                    solution:
                        'Xây dựng module Thống kê côn trùng với biểu đồ ECharts đa chiều (phân bố, phân loại, trung bình/năm) kèm xuất Excel/Chart & tối ưu cache API. Chuẩn hóa ĐVHC mới, Import/Export/QR Code cho hàng loạt module và xây dựng màn hình theo dõi tiêu chí NTM cho 82 xã.',
                    impact:
                        'Đáp ứng đầy đủ nghiệp vụ cho tài khoản cấp Chi cục & Tỉnh, rút ngắn thời gian tổng hợp báo cáo định kỳ và mở rộng không gian hiển thị dữ liệu trực quan.',
                    stack: ['Laravel', 'Vue.js', 'ECharts', 'OpenLayers', 'Excel Engine', 'QR Code'],
                },
                {
                    id: 'thuyloi-hcm',
                    tag: 'Enterprise Web • Mobile App • GIS',
                    year: '2026',
                    title: 'Hệ thống Quản lý Thủy lợi TP. Hồ Chí Minh',
                    shortDesc: 'Giải pháp quản trị công trình thủy lợi, đặt hàng & khối lượng dịch vụ công ích trên cả Web Dashboard và Mobile App (iOS/Android).',
                    image: '/images/portfolio/rynan/thuyloi-hcm.png',
                    metrics: ['~24 MB Mobile App', 'Web + iOS/Android', 'Full Source & DB Docs'],
                    problem:
                        'Hệ thống vận hành song song trên Web và Mobile cần đồng bộ giao diện, xử lý tải bản đồ công trình nhanh ở lần truy cập đầu tiên, kiểm soát chặt lỗi Import/SQL và đáp ứng tiêu chuẩn nghiệm thu bàn giao đầy đủ.',
                    solution:
                        'Phát triển 2 module Quản lý đặt hàng & khối lượng dịch vụ công ích trên Mobile, chuẩn hóa toàn bộ thông báo lỗi SQL/Validation, bổ sung kiểm tra template trước khi Import, xử lý build iOS và tối ưu bundle Mobile App xuống ~24 MB.',
                    impact:
                        'Hoàn thiện trọn gói tài liệu mô tả CSDL, cấu trúc hệ thống, danh sách dependencies và đóng gói mã nguồn đầy đủ (Web + Mobile) sẵn sàng nghiệm thu & bảo trì dài hạn.',
                    stack: ['Laravel', 'Vue.js', 'Mobile iOS/Android', 'OpenLayers', 'SMS OTP', 'System Docs'],
                },
                {
                    id: 'genai-maps',
                    tag: 'GenAI • Spatial Analytics • Weather',
                    year: '2026',
                    title: 'Bản đồ GenAI Xâm nhập mặn & Giám sát Thời tiết',
                    shortDesc: 'Hệ thống bản đồ chuyên đề kết hợp GenAI dự báo xâm nhập mặn, bản đồ nhiệt độ, trạm thời tiết MEMS và thanh thời gian di trú.',
                    image: '/images/portfolio/rynan/genai-salinity-map.png',
                    metrics: ['GenAI Forecast', 'Timeline Playback', 'MEMS Weather Stations'],
                    problem:
                        'Cần trực quan hóa dữ liệu môi trường biến động theo thời gian (độ mặn, nhiệt độ, di trú côn trùng) trên bản đồ đa lớp sông/kênh rạch với độ chính xác cao trên cả Desktop lẫn Mobile.',
                    solution:
                        'Xây dựng module GenAI Bản đồ xâm nhập mặn & Bản đồ nhiệt độ, tích hợp lớp layer sông tương tác, danh sách trạm thời tiết/MEMS, thanh thời gian (timeline) & chú thích trực quan, cùng tính năng Auto Mode Calc trên Mobile.',
                    impact:
                        'Giúp cơ quan quản lý và nông hộ theo dõi diễn biến thời tiết, xâm nhập mặn và dự báo sớm ngay trên bản đồ số với tốc độ phản hồi mượt mà.',
                    stack: ['OpenLayers', 'GenAI Integration', 'Spatial Layers', 'Mobile Forecast UI', 'Vue.js'],
                },
                {
                    id: 'daklak-map',
                    tag: 'Digital Map • GIS • Multi-Device',
                    year: '2026',
                    title: 'Bản đồ số Đắk Lắk & Bản đồ Nông sản',
                    shortDesc: 'Hệ thống bản đồ số cấp tỉnh tích hợp thông tin làng nghề, nông sản chủ lực, phân quyền chi tiết và tối ưu hiển thị Desktop/Tablet.',
                    image: '/images/portfolio/rynan/daklak-digital-map.png',
                    metrics: ['Auto-Focus Ranh giới', 'Song ngữ VI/EN', 'Desktop & Tablet'],
                    problem:
                        'Bản đồ chứa lượng lớn điểm dữ liệu nông sản, làng nghề và ranh giới hành chính cần thao tác click/zoom chính xác, phân quyền chặt chẽ và trải nghiệm đồng nhất trên nhiều kích thước màn hình.',
                    solution:
                        'Xây dựng chức năng tự động focus bản đồ và hiển thị ranh giới khi chọn phường/xã, tối ưu thao tác click location/zoom, chuẩn hóa hiển thị hình ảnh làng nghề và thiết kế giao diện responsive chuyên biệt cho Desktop & Tablet.',
                    impact:
                        'Nâng cao trải nghiệm tra cứu bản đồ nông sản trực quan cho người dân và lãnh đạo địa phương, hỗ trợ đầy đủ nội dung song ngữ.',
                    stack: ['OpenLayers', 'Vue.js', 'Responsive GIS', 'RBAC', 'i18n'],
                },
                {
                    id: 'txng-dongthap',
                    tag: 'Traceability • Public Portal • Security',
                    year: '2026',
                    title: 'Truy xuất Nguồn gốc Nông sản Đồng Tháp',
                    shortDesc: 'Cổng thông tin truy xuất nguồn gốc nông sản, quản lý tin tức, văn bản quy định và bảo vệ dữ liệu mã số vùng trồng cho khách.',
                    image: '/images/portfolio/rynan/txng-dongthap.png',
                    metrics: ['Public Portal', 'Data Masking', 'CMS Tin tức & Văn bản'],
                    problem:
                        'Cổng thông tin phục vụ cả người tiêu dùng lẫn cơ quan quản lý cần bảo vệ thông tin nhạy cảm (Mã số vùng trồng, Mã nội địa) đối với khách chưa đăng nhập, đồng thời cung cấp hệ thống tin tức & hướng dẫn chuẩn xác.',
                    solution:
                        'Xây dựng chức năng ẩn/bảo vệ Mã số vùng trồng & Mã nội địa cho khách, phát triển trọn bộ module quản lý Tin tức, Hướng dẫn sử dụng và Văn bản quy định, đồng bộ typography toàn cổng và tăng cường Security Headers.',
                    impact:
                        'Đảm bảo an toàn thông tin truy xuất nguồn gốc và tạo kênh tra cứu minh bạch, chuyên nghiệp cho nông sản tỉnh Đồng Tháp.',
                    stack: ['Laravel', 'Vue 3', 'Vuetify', 'CMS Module', 'Security Headers'],
                },
            ],
        },
        earlier: {
            eyebrow: '05 / DỰ ÁN CÁ NHÂN & NỀN TẢNG HỌC VẤN',
            title: 'Những sản phẩm nền tảng trước khi lên Senior',
            subtitle: 'Các dự án cá nhân & nghiên cứu từ giai đoạn đầu giúp hình thành tư duy Fullstack, Microservices và UI/UX.',
            projects: [
                {
                    title: 'TDGM Victory Microservice',
                    category: 'Microservices • Backend',
                    desc: 'Hệ thống quản lý kiến trúc Microservices triển khai trên Railway, tập trung vào tách biệt dịch vụ và mở rộng linh hoạt.',
                    url: 'https://tdgm-victory-microserver.up.railway.app/',
                    image: '/images/portfolio/legacy/tdgm-victory-system.jpg',
                },
                {
                    title: 'SIS-Intern System',
                    category: 'ReactJS • Node.js • MongoDB',
                    desc: 'Hệ thống quản lý quá trình thực tập sinh viên đa vai trò (Admin, Giảng viên, Sinh viên) với quy trình báo cáo trực tuyến.',
                    url: 'https://sisterntvu-bangbaocao.netlify.app/',
                    image: '/images/portfolio/legacy/sis-intern-system.jpg',
                },
                {
                    title: 'ITHub Learning Platform',
                    category: 'Fullstack • UX',
                    desc: 'Nền tảng học lập trình trực tuyến lấy cảm hứng từ F8, tối ưu trải nghiệm học tập và kiến trúc API backend.',
                    url: 'https://ithub-learning.onrender.com/',
                    image: '/images/portfolio/legacy/ithub-learning.jpg',
                },
                {
                    title: 'UI/UX Travel Editorial',
                    category: 'UI/UX • Motion',
                    desc: 'Giao diện blog du lịch chú trọng trải nghiệm thị giác, bố cục hiện đại và hiệu ứng cuộn mượt.',
                    url: 'https://lamhuetrung-travel.netlify.app/',
                    image: '/images/portfolio/legacy/travel-ui-ux.jpg',
                },
            ],
            education: {
                school: 'Đại học Trà Vinh (Tra Vinh University)',
                major: 'Kỹ sư Công nghệ Thông tin',
                note: 'Nền tảng vững chắc về Kỹ thuật phần mềm, Hệ quản trị CSDL và Phát triển ứng dụng Web/Mobile.',
            },
        },
        contact: {
            eyebrow: '06 / SẴN SÀNG HỢP TÁC',
            title: 'Cùng kiến tạo những hệ thống bền vững & sắc nét',
            subtitle: 'Luôn cởi mở trao đổi về kiến trúc hệ thống Web Fullstack, Bản đồ GIS, Mobile App hoặc các cơ hội hợp tác kỹ thuật cấp Senior.',
            emailLabel: 'Email công việc',
            copyEmail: 'Sao chép Email',
            copied: 'Đã sao chép!',
            locationLabel: 'Khu vực làm việc',
            locationValue: 'Việt Nam (Trà Vinh / TP.HCM / Remote)',
            statusLabel: 'Trạng thái',
            statusValue: 'Senior Software Engineer tại Rynan Technologies',
            adminCta: 'Đăng nhập Hệ thống Quản trị',
            footerNote: '© 2026 Lâm Huệ Trung. Thiết kế theo phong cách Light Swiss Scrollytelling.',
        },
    },
    en: {
        nav: {
            chapters: [
                { id: 'hero', index: '01', label: 'Overview' },
                { id: 'about', index: '02', label: 'Senior Journey' },
                { id: 'skills', index: '03', label: 'Core Stack' },
                { id: 'cases', index: '04', label: 'Rynan Cases' },
                { id: 'earlier', index: '05', label: 'Earlier & Edu' },
                { id: 'contact', index: '06', label: 'Contact' },
            ],
            adminLogin: 'Admin Portal',
            scrollHint: 'Scroll or press ↑ ↓ to navigate chapters',
        },
        hero: {
            eyebrow: 'RYNAN TECHNOLOGIES VIETNAM • 2025 – PRESENT',
            name: 'Lam Hue Trung',
            role: 'Senior Software Engineer',
            subtitle: 'Fullstack • GIS & Spatial Systems • Mobile Architecture',
            summary:
                'Architecting and delivering provincial-scale AgriTech platforms, multi-layer GIS digital maps, and high-performance mobile applications. Focused on enterprise reliability, spatial data performance, and crisp editorial UX.',
            ctaPrimary: 'Explore 5 Case Studies',
            ctaSecondary: 'Get in Touch',
            metrics: [
                { value: '05+', label: 'Provincial / City Systems', sub: 'VDAPES, HCMC, Dak Lak, Dong Thap, Vinh Long' },
                { value: '82 Communes', label: 'New Rural Analytics Scope', sub: 'Multi-tier criteria & self-assessment charts' },
                { value: '~24 MB', label: 'Mobile App Optimization', sub: 'Faster first-load GIS map rendering' },
                { value: 'End-to-End', label: 'Enterprise Delivery', sub: 'Web, iOS/Android, GIS & Full DB Docs' },
            ],
        },
        about: {
            eyebrow: '02 / SENIOR JOURNEY & ARCHITECTURE MINDSET',
            title: 'From feature coding to owning production systems',
            lead: 'At Rynan Technologies, I have led and optimized mission-critical modules spanning Web Dashboards, multi-layer GIS maps, GenAI forecasting, and cross-platform Mobile Apps.',
            pillars: [
                {
                    code: 'ARCH',
                    title: 'System Design & Standardization',
                    desc: 'Standardized system-wide error handling (SQL, validation, session), designed dynamic multi-tier administrative RBAC, and authored full DB/Architecture handover docs.',
                },
                {
                    code: 'PERF',
                    title: 'Performance & UX Engineering',
                    desc: 'Reduced Mobile App footprint to ~24 MB, accelerated initial GIS map load, optimized analytics API caching, and unified Desktop/Tablet/Mobile UX.',
                },
                {
                    code: 'SEC',
                    title: 'Security & Operational Reliability',
                    desc: 'Hardened Security Headers, enforced guest data masking for sensitive planting-area codes, and implemented strict Excel template validation prior to import.',
                },
            ],
            timeline: [
                {
                    period: '2025 – Present',
                    role: 'Senior Software Engineer — Rynan Technologies',
                    detail: 'Leading development & optimization across VDAPES, HCMC Irrigation, Dak Lak Digital Map, Dong Thap Traceability, and GenAI Weather/Salinity Maps.',
                },
                {
                    period: '2021 – 2025',
                    role: 'B.Eng. in Information Technology — Tra Vinh University',
                    detail: 'Built a strong foundation in Software Engineering, Database Systems, and Fullstack Web/Mobile development.',
                },
            ],
        },
        skills: {
            eyebrow: '03 / CORE ENGINEERING CAPABILITIES',
            title: '4 Production-Proven Technology Pillars',
            subtitle: 'No arbitrary percentage bars — every capability below is battle-tested in live government and enterprise deployments.',
            groups: [
                {
                    index: '01',
                    title: 'Backend & System Architecture',
                    desc: 'Scalable APIs, multi-tier administrative RBAC, large-scale Excel Import/Export engines, and standardized error pipelines.',
                    tags: ['Laravel / PHP', 'Node.js', 'RESTful API', 'PostgreSQL / PostGIS', 'MySQL', 'MongoDB', 'Redis Cache', 'RBAC & Security Headers'],
                },
                {
                    index: '02',
                    title: 'Frontend & Data Visualization',
                    desc: 'Complex enterprise dashboards, insect correlation analytics, New Rural progress charts, and seamless bilingual interfaces.',
                    tags: ['Vue 2 / Vue 3', 'Vuetify', 'ReactJS', 'Tailwind CSS', 'ECharts', 'GSAP & Lenis', 'Responsive Desktop/Tablet', 'i18n VI/EN'],
                },
                {
                    index: '03',
                    title: 'GIS, Spatial & GenAI Maps',
                    desc: 'Multi-layer digital maps (rivers, planned forests, agricultural zones, migration timelines) and GenAI salinity/temperature forecasting.',
                    tags: ['OpenLayers', 'GeoJSON / Vector Layers', 'Tile Cache', 'Boundary Auto-Focus', 'Salinity Map', 'GenAI Temperature Map', 'Timeline Playback'],
                },
                {
                    index: '04',
                    title: 'Mobile & Delivery Engineering',
                    desc: 'Cross-platform mobile engineering, iOS/Android builds, ~24MB bundle optimization, and enterprise handover packaging.',
                    tags: ['Mobile Web / Hybrid App', 'iOS & Android Build', 'App Size Optimization (~24MB)', 'SMS OTP Flow', 'System & DB Documentation', 'Git & CI/CD'],
                },
            ],
        },
        cases: {
            eyebrow: '04 / FEATURED CASE STUDIES — RYNAN TECHNOLOGIES (2025–2026)',
            title: 'Provincial & Enterprise Production Systems',
            viewDetail: 'Inspect Architecture',
            closeDetail: 'Close',
            problemLabel: 'Context & Challenge',
            solutionLabel: 'Engineering Solution',
            impactLabel: 'Impact & Scale',
            items: [
                {
                    id: 'vdapes',
                    tag: 'AgriTech • Data Viz • GIS',
                    year: '2026',
                    title: 'VDAPES Ecosystem & New Rural Analytics',
                    shortDesc: 'Multi-department digital agriculture platform (Crop Protection, Forestry, Fisheries, Irrigation, Rural Dev) with smart insect analytics.',
                    image: '/images/portfolio/rynan/vdapes-analytics.png',
                    secondaryImage: '/images/portfolio/rynan/vdapes-forest-gis.png',
                    metrics: ['82 Communes', '5 Sub-Departments', 'ECharts & Excel Export'],
                    problem:
                        'Agricultural data was fragmented across provincial sub-departments under changing 2-tier administrative boundaries, requiring real-time insect correlation analytics and New Rural criteria tracking.',
                    solution:
                        'Built multi-dimensional ECharts insect analytics (distribution, harmful/beneficial classification, yearly trends) with Excel/Chart export & API cache fixes. Standardized administrative units, QR/Import/Export flows, and 82-commune NTM dashboards.',
                    impact:
                        'Empowered provincial and sub-department operators with reliable reporting, faster data synthesis, and collapsible high-density workspace layouts.',
                    stack: ['Laravel', 'Vue.js', 'ECharts', 'OpenLayers', 'Excel Engine', 'QR Code'],
                },
                {
                    id: 'thuyloi-hcm',
                    tag: 'Enterprise Web • Mobile App • GIS',
                    year: '2026',
                    title: 'Ho Chi Minh City Irrigation Management',
                    shortDesc: 'End-to-end irrigation infrastructure, public service ordering, and volume tracking across Web Dashboard and iOS/Android Mobile App.',
                    image: '/images/portfolio/rynan/thuyloi-hcm.png',
                    metrics: ['~24 MB Mobile App', 'Web + iOS/Android', 'Full Source & DB Docs'],
                    problem:
                        'Required synchronized Web and Mobile experiences, fast initial GIS map loading, strict Excel import validation, and complete enterprise handover documentation.',
                    solution:
                        'Delivered 2 mobile service-ordering modules, standardized SQL/Validation error responses, added pre-import template verification, resolved iOS build/session issues, and slimmed the Mobile App to ~24 MB.',
                    impact:
                        'Delivered full Database Design, System Architecture, Dependency Inventory, and production-ready Web & Mobile source packages for long-term maintenance.',
                    stack: ['Laravel', 'Vue.js', 'Mobile iOS/Android', 'OpenLayers', 'SMS OTP', 'System Docs'],
                },
                {
                    id: 'genai-maps',
                    tag: 'GenAI • Spatial Analytics • Weather',
                    year: '2026',
                    title: 'GenAI Salinity & Weather Monitoring Maps',
                    shortDesc: 'Thematic spatial maps powered by GenAI for salinity intrusion, temperature forecasting, MEMS weather stations, and migration timelines.',
                    image: '/images/portfolio/rynan/genai-salinity-map.png',
                    metrics: ['GenAI Forecast', 'Timeline Playback', 'MEMS Weather Stations'],
                    problem:
                        'Needed to visualize rapidly changing environmental indicators (salinity, temperature, insect migration) over interactive river layers across Desktop and Mobile.',
                    solution:
                        'Engineered GenAI Salinity and Temperature map modules, interactive river layers, MEMS weather station directories, migration-style timeline controls, and Mobile Auto Mode Calc.',
                    impact:
                        'Enabled timely environmental monitoring and early forecasting for both authorities and farmers on an intuitive spatial interface.',
                    stack: ['OpenLayers', 'GenAI Integration', 'Spatial Layers', 'Mobile Forecast UI', 'Vue.js'],
                },
                {
                    id: 'daklak-map',
                    tag: 'Digital Map • GIS • Multi-Device',
                    year: '2026',
                    title: 'Dak Lak Digital & Agricultural Map',
                    shortDesc: 'Provincial digital map showcasing craft villages, key agricultural products, granular RBAC, and responsive Desktop/Tablet layouts.',
                    image: '/images/portfolio/rynan/daklak-digital-map.png',
                    metrics: ['Boundary Auto-Focus', 'Bilingual VI/EN', 'Desktop & Tablet'],
                    problem:
                        'Dense agricultural and administrative boundary layers required precise click/zoom interactions, strict role permissions, and consistent multi-device responsiveness.',
                    solution:
                        'Implemented automatic map focus and boundary highlighting on commune selection, fixed location click/zoom behavior, resolved craft village media rendering, and built dedicated Desktop/Tablet layouts.',
                    impact:
                        'Elevated spatial discovery for citizens and local leadership with full bilingual support.',
                    stack: ['OpenLayers', 'Vue.js', 'Responsive GIS', 'RBAC', 'i18n'],
                },
                {
                    id: 'txng-dongthap',
                    tag: 'Traceability • Public Portal • Security',
                    year: '2026',
                    title: 'Dong Thap Agricultural Traceability Portal',
                    shortDesc: 'Public traceability portal featuring news/regulation CMS, unified typography, and guest data masking for planting-area codes.',
                    image: '/images/portfolio/rynan/txng-dongthap.png',
                    metrics: ['Public Portal', 'Data Masking', 'News & Regulations CMS'],
                    problem:
                        'Public-facing traceability portal needed to protect sensitive planting-area and domestic codes from unauthenticated visitors while managing official news and legal guides.',
                    solution:
                        'Implemented guest masking for sensitive codes, built the complete News, User Guide, and Regulations CMS module, unified portal typography, and hardened Security Headers.',
                    impact:
                        'Delivered a secure, transparent public traceability experience for Dong Thap agricultural products.',
                    stack: ['Laravel', 'Vue 3', 'Vuetify', 'CMS Module', 'Security Headers'],
                },
            ],
        },
        earlier: {
            eyebrow: '05 / EARLIER PROJECTS & EDUCATION',
            title: 'Foundational builds before Senior Engineering',
            subtitle: 'Earlier personal and academic projects that shaped my Fullstack, Microservices, and UI/UX craft.',
            projects: [
                {
                    title: 'TDGM Victory Microservice',
                    category: 'Microservices • Backend',
                    desc: 'Microservices-based management system deployed on Railway, focused on service isolation and scalability.',
                    url: 'https://tdgm-victory-microserver.up.railway.app/',
                    image: '/images/portfolio/legacy/tdgm-victory-system.jpg',
                },
                {
                    title: 'SIS-Intern System',
                    category: 'ReactJS • Node.js • MongoDB',
                    desc: 'Multi-role student internship management platform (Admin, Lecturer, Student) with online reporting workflows.',
                    url: 'https://sisterntvu-bangbaocao.netlify.app/',
                    image: '/images/portfolio/legacy/sis-intern-system.jpg',
                },
                {
                    title: 'ITHub Learning Platform',
                    category: 'Fullstack • UX',
                    desc: 'Online coding education platform inspired by F8, optimizing learning UX and backend API structure.',
                    url: 'https://ithub-learning.onrender.com/',
                    image: '/images/portfolio/legacy/ithub-learning.jpg',
                },
                {
                    title: 'UI/UX Travel Editorial',
                    category: 'UI/UX • Motion',
                    desc: 'Visual-first travel blog interface exploring modern layout rhythm and smooth scroll interactions.',
                    url: 'https://lamhuetrung-travel.netlify.app/',
                    image: '/images/portfolio/legacy/travel-ui-ux.jpg',
                },
            ],
            education: {
                school: 'Tra Vinh University (TVU)',
                major: 'B.Eng. in Information Technology',
                note: 'Solid academic foundation in Software Engineering, Database Systems, and Web/Mobile Application Development.',
            },
        },
        contact: {
            eyebrow: '06 / OPEN FOR COLLABORATION',
            title: 'Let’s engineer resilient, high-craft systems together',
            subtitle: 'Open to discussions on Fullstack Architecture, GIS & Spatial Systems, Mobile Optimization, and Senior Engineering collaborations.',
            emailLabel: 'Work Email',
            copyEmail: 'Copy Email',
            copied: 'Copied!',
            locationLabel: 'Location',
            locationValue: 'Vietnam (Tra Vinh / HCMC / Remote)',
            statusLabel: 'Current Role',
            statusValue: 'Senior Software Engineer at Rynan Technologies',
            adminCta: 'Sign in to Admin Portal',
            footerNote: '© 2026 Lam Hue Trung. Crafted in Light Swiss Scrollytelling.',
        },
    },
};

export const SOCIAL_LINKS = [
    { label: 'GitHub', href: 'https://github.com/LamHueTrung', icon: 'github' },
    { label: 'Facebook', href: 'https://www.facebook.com/namphong.lam.12/', icon: 'facebook' },
    { label: 'TikTok', href: 'https://www.tiktok.com/@huetrungcoder', icon: 'tiktok' },
];

export const CONTACT_EMAIL = 'lamhuetrung.dev@gmail.com';
