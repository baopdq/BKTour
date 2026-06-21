/* JS Document */

/******************************

[Table of Contents]

1. Vars and Inits
2. Set Header
3. Init Menu
4. Init Search
5. Init More Options
6. Init Listing Slider
7. Init Lightbox
8. Init Google Map
9. Init Search Form


******************************/

$(document).ready(function()
{
	"use strict";

	/* 

	1. Vars and Inits

	*/
	// [Dòng 20 - 55]: Khởi tạo các biến toàn cục cho trang chi tiết tour/khách sạn (menu, header, map, searchActive) và đăng ký sự kiện resize/scroll để cập nhật Header. Đồng thời chạy các hàm khởi tạo menu mobile, các tab tìm kiếm, hiển thị tùy chọn mở rộng, slider danh sách ảnh khách sạn, lightbox xem ảnh phóng to, bản đồ Google Map và form tìm kiếm.

	var menu = $('.menu');
	var menuActive = false;
	var header = $('.header');
	var map;
	var searchActive = false;

	setHeader();

	$(window).on('resize', function()
	{
		setHeader();
	});

	$(document).on('scroll', function()
	{
		setHeader();
	});

	initMenu();
	initSearch();
	initMoreOptions();
	initListingSlider();
	initLightbox();
	initGoogleMap();
	initSearchForm();

	/* 

	2. Set Header

	*/
	// [Dòng 62 - 90]: Hàm cập nhật class 'scrolled' cho Header dựa trên khoảng cách cuộn trang (scrollTop > 100px). Nếu đang mở menu mobile trên thiết bị màn hình rộng thì đóng menu.

	function setHeader()
	{
		if(window.innerWidth < 992)
		{
			if($(window).scrollTop() > 100)
			{
				header.addClass('scrolled');
			}
			else
			{
				header.removeClass('scrolled');
			}
		}
		else
		{
			if($(window).scrollTop() > 100)
			{
				header.addClass('scrolled');
			}
			else
			{
				header.removeClass('scrolled');
			}
		}
		if(window.innerWidth > 991 && menuActive)
		{
			closeMenu();
		}
	}

	/* 

	3. Init Menu

	*/
	// [Dòng 98 - 143]: Đăng ký sự kiện click chuột cho Hamburger menu và nút đóng menu. Khi người dùng click, thêm hoặc xóa class 'active' cho menu mobile.

	function initMenu()
	{
		if($('.hamburger').length && $('.menu').length)
		{
			var hamb = $('.hamburger');
			var close = $('.menu_close_container');

			hamb.on('click', function()
			{
				if(!menuActive)
				{
					openMenu();
				}
				else
				{
					closeMenu();
				}
			});

			close.on('click', function()
			{
				if(!menuActive)
				{
					openMenu();
				}
				else
				{
					closeMenu();
				}
			});

	
		}
	}

	function openMenu()
	{
		menu.addClass('active');
		menuActive = true;
	}

	function closeMenu()
	{
		menu.removeClass('active');
		menuActive = false;
	}

    /* 

	4. Init Search

	*/
	// [Dòng 151 - 166]: Thiết lập sự kiện click cho các tab tìm kiếm nhanh để hiển thị bảng panel tương ứng với tab được click.

	function initSearch()
	{
		if($('.search_tab').length)
		{
			$('.search_tab').on('click', function()
			{
				$('.search_tab').removeClass('active');
				$(this).addClass('active');
				var clickedIndex = $('.search_tab').index(this);

				var panels = $('.search_panel');
				panels.removeClass('active');
				$(panels[clickedIndex]).addClass('active');
			});
		}
	}

	/* 

	5. Init More Options

	*/
	// [Dòng 174 - 200]: Hàm bật/tắt hiển thị danh sách các tùy chọn tìm kiếm nâng cao (more options) và thực hiện hoạt ảnh mở rộng bằng max-height dựa trên scrollHeight.

	function initMoreOptions()
	{
		if($('.more_options').length)
		{
			var triggerEle = $('.more_options_trigger');
			var ele = $('.more_options_list');

			triggerEle.on('click', function(e)
			{
				e.preventDefault();
				triggerEle.toggleClass('active');
				ele.toggleClass('active');

				var panel = ele;
				var panelH = ele.prop('scrollHeight') + "px";
				
				if(panel.css('max-height') == "0px")
				{
					panel.css('max-height', panel.prop('scrollHeight') + "px");
				}
				else
				{
					panel.css('max-height', "0px");
				} 
			});
		}
	}

	/* 

	6. Init Listing Slider

	*/
	// [Dòng 208 - 253]: Khởi tạo slider Owl Carousel cho khu vực slider danh sách hình ảnh (hotel_slider). Cấu hình responsive thay đổi số lượng item hiển thị tùy theo kích thước màn hình và thiết lập các sự kiện click cho các nút điều hướng tiếp/quay lại tùy chỉnh.

	function initListingSlider()
	{
		if($('.hotel_slider').length)
		{
			var hotelSlider = $('.hotel_slider');

			hotelSlider.owlCarousel(
			{
				loop:true,
				nav:false,
				dots:false,
				margin:16,
				responsive:
				{
					0:{items:2},
					320:{items:3},
					480:{items:4},
					575:{items:5},
					768:{items:7},
					992:{items:8},
					1199:{items:9}
				}
			});

			/* Custom nav events */
			if($('.hotel_slider_prev').length)
			{
				var prev = $('.hotel_slider_prev');

				prev.on('click', function()
				{
					hotelSlider.trigger('prev.owl.carousel');
				});
			}

			if($('.hotel_slider_next').length)
			{
				var next = $('.hotel_slider_next');

				next.on('click', function()
				{
					hotelSlider.trigger('next.owl.carousel');
				});
			}
		}
	}

	/*
 
	7. Init Lightbox

	*/
	// [Dòng 261 - 270]: Khởi tạo Colorbox (lightbox hiển thị hình ảnh) cho các phần tử có class '.colorbox' để người dùng có thể xem ảnh phóng to đầy màn hình.

	function initLightbox()
	{
		if($('.cboxElement').length)
		{
			$('.colorbox').colorbox(
			{
				rel:'colorbox'
			});
		}
	}

	/* 

	8. Init Google Map

	*/
	// [Dòng 278 - 313]: Khởi tạo Google Map định vị vị trí địa lý của tour/khách sạn. Cấu hình tỷ lệ thu phóng, kiểu bản đồ, tắt tính năng cuộn bản đồ bằng con lăn chuột, và đăng ký sự kiện resize cửa sổ để tự động căn giữa lại bản đồ.

	function initGoogleMap()
	{
		var myLatlng = new google.maps.LatLng(36.132229, -5.351153);
    	var mapOptions = 
    	{
    		center: myLatlng,
	       	zoom: 17,
			mapTypeId: google.maps.MapTypeId.ROADMAP,
			draggable: true,
			scrollwheel: false,
			zoomControl: true,
			zoomControlOptions:
			{
				position: google.maps.ControlPosition.RIGHT_CENTER
			},
			mapTypeControl: false,
			scaleControl: false,
			streetViewControl: false,
			rotateControl: false,
			fullscreenControl: true,
			styles:[]
    	}

    	// Initialize a map with options
    	map = new google.maps.Map(document.getElementById('map'), mapOptions);
   
		// Re-center map after window resize
		google.maps.event.addDomListener(window, 'resize', function()
		{
			setTimeout(function()
			{
				google.maps.event.trigger(map, "resize");
				map.setCenter(myLatlng);
			}, 1400);
		});
	}

	/* 

	9. Init Search Form

	*/
	// [Dòng 321 - 358]: Bật mở nhanh thanh tìm kiếm khi click icon search và đăng ký sự kiện click một lần lên document để đóng thanh tìm kiếm khi nhấn ra ngoài vùng nhập liệu.

	function initSearchForm()
	{
		if($('.search_form').length)
		{
			var searchForm = $('.search_form');
			var searchInput = $('.search_content_input');
			var searchButton = $('.content_search');

			searchButton.on('click', function(event)
			{
				event.stopPropagation();

				if(!searchActive)
				{
					searchForm.addClass('active');
					searchActive = true;

					$(document).one('click', function closeForm(e)
					{
						if($(e.target).hasClass('search_content_input'))
						{
							$(document).one('click', closeForm);
						}
						else
						{
							searchForm.removeClass('active');
							searchActive = false;
						}
					});
				}
				else
				{
					searchForm.removeClass('active');
					searchActive = false;
				}
			});	
		}
	}
});