READ ME

WHAT THIS PROJECT IS:
This project was created for a database college course. The goal of this program is to assist collectors and would be collectors (or even people with existing colelctions)
organize their owned product both digitally and physically.

HOW TO LAUNCH

First, you will need to have a program that can host a server on your computer locally. For these instructions we will use XAMPP

1.Launch XAMPP and Start both the APACHE and MYSQL servers.

2. Open the file explorer in XAMPP
2.5. If you haven't download the shelf-life folder off my github page.

3. Make sure shelf-life is in the htdocs folder, this is the folder that APACHE uses to access the files.

4. Open the database.sql with a text reader like visual studio or notepad. Keep this open for now.

5. In XAMPP Start MYSQL then click on its Admin button, this will open the phpMyAdmin

6. At the very top of the page you should see SQL next to databases, you may now copy and paste database.sql in the text box. Then click go towards the bottom.

7. If everything is good, the SQL should be green. This SQL is used to track the data input of your user information, collection data, and images.
it is important to note that all this is stored locally on your computer and you do not need to redo this process again if you want to run the site again.

8.Now that you have the SQL database in, run the sever locally using https://localhost/shelf-life

9.The site will then open to the login page. old users can login and new users can "register" with a username, email, and password like a site. (This does not send an email.)

10. From there, you can use the site as you see fit! everything is pretty self explanatory from here!
