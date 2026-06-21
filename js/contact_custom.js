/* JS Document */

/******************************

[Table of Contents]

1. Vars and Inits
2. Set Header
3. Init Menu
4. Init Google Map
5. Init Search Form


******************************/

$(document).ready(function()
{
	"use strict";

	/* 

	1. Vars and Inits

	*/
	// [Dòng 16 - 47]: Khởi tạo các biến dùng chung cho trang liên hệ (menu, header, map, searchActive) và thiết lập các sự kiện thay đổi kích thước màn hình hoặc cuộn trang để cập nhật Header, đồng thời gọi các hàm khởi tạo Menu, Google Map và Form tìm kiếm.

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
	initGoogleMap();
	initSearchForm();

	/* 

	2. Set Header

	*/
	// [Dòng 54 - 82]: Cập nhật class 'scrolled' cho phần tử header dựa trên vị trí cuộn chuột hiện tại (lớn hơn 100px). Nếu ở màn hình lớn (> 991px) và menu mobile đang hiển thị thì tự động đóng menu.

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
	// [Dòng 90 - 133]: Đăng ký sự kiện click chuột cho nút Hamburger (để mở) và biểu tượng đóng trên menu di động. Các hàm openMenu() và closeMenu() sẽ thêm/xóa class 'active' tương ứng.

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

	4. Init Google Map

	*/
	// [Dòng 141 - 176]: Khởi tạo Google Map dựa trên tọa độ vĩ độ và kinh độ cho trước. Thiết lập các thông số như tỷ lệ thu phóng (zoom), loại bản đồ, vô hiệu hóa cuộn bằng con lăn chuột (scrollwheel) và đăng ký sự kiện resize để căn giữa lại bản đồ khi cửa sổ thay đổi kích thước.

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

	8. Init Search Form

	*/
	// [Dòng 184 - 221]: Hàm thiết lập tương tác cho thanh tìm kiếm. Khi click nút tìm kiếm, nó hiển thị/ẩn form tìm kiếm bằng cách toggle class 'active'. Đồng thời lắng nghe sự kiện click một lần trên toàn bộ trang để đóng thanh tìm kiếm nếu click ra ngoài.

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