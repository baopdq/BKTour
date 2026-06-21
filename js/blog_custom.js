/* JS Document */

/******************************

[Table of Contents]

1. Vars and Inits
2. Set Header
3. Init Menu
4. Init Lightbox
5. Init Search Form


******************************/

$(document).ready(function()
{
	"use strict";

	/* 

	1. Vars and Inits

	*/
	// [Dòng 16 - 46]: Khởi tạo các biến dùng chung (menu, header, searchActive), đăng ký các trình xử lý sự kiện cuộn trang (scroll) và thay đổi kích thước cửa sổ (resize) để thay đổi kiểu hiển thị của Header, đồng thời gọi các hàm khởi tạo Menu, Lightbox và Search Form.

	var menu = $('.menu');
	var menuActive = false;
	var header = $('.header');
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
	initLightbox();
	initSearchForm();

	/* 

	2. Set Header

	*/
	// [Dòng 53 - 81]: Hàm setHeader thực hiện thêm/xóa class 'scrolled' cho header tùy theo khoảng cách cuộn trang (scrollTop > 100px). Nếu chiều rộng màn hình lớn hơn 991px và menu đang mở, nó cũng tự động đóng menu.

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
	// [Dòng 89 - 132]: Thiết lập sự kiện click cho Hamburger menu và nút đóng menu. Khi nhấn vào, thêm hoặc loại bỏ class 'active' của menu để hiển thị/ẩn menu trên các giao diện di động.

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

	4. Init Lightbox

	*/
	// [Dòng 140 - 150]: Khởi tạo Colorbox (một thư viện lightbox jQuery) cho các phần tử có class '.colorbox' nằm trong thư viện hình ảnh để hiển thị ảnh phóng to khi click vào.

	function initLightbox()
	{
		if($('.gallery_item').length)
		{
			$('.colorbox').colorbox(
			{
				rel:'colorbox',
				photo: true
			});
		}
	}

	/* 

	5. Init Search Form

	*/
	// [Dòng 158 - 195]: Khởi tạo form tìm kiếm. Click vào nút tìm kiếm sẽ kích hoạt hoặc ẩn form này. Đăng ký sự kiện click toàn trang để đóng form tìm kiếm khi người dùng click ra ngoài khu vực nhập liệu.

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